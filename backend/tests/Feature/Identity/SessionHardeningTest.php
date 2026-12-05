<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Kernel\Ids\PublicId;
use App\Modules\Identity\Http\SessionAuthenticator;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\CarriesSession;
use Tests\Concerns\RefreshDatabaseAsOwner;
use Tests\TestCase;

/**
 * Session hardening (PHASE-03 spec S5, 03-T5; F-006): cookie flags, a new session id on sign-in and sign-out,
 * idle timeout 30 minutes, absolute limit 12 hours.
 */
final class SessionHardeningTest extends TestCase
{
    use CarriesSession;
    use RefreshDatabaseAsOwner;

    /** @var list<string> */
    protected array $connectionsToTransact = [];

    private const string PASSWORD = 'velvet orbit canyon 42';

    protected function setUp(): void
    {
        parent::setUp();
        $this->truncate();
        DB::connection('pgsql_platform')->table('users')->insert([
            'public_id' => PublicId::generate(), 'email' => 'ann@example.test', 'name' => 'Ann Example', 'password' => Hash::make(self::PASSWORD),
        ]);
    }

    protected function tearDown(): void
    {
        $this->truncate();
        parent::tearDown();
    }

    private function truncate(): void
    {
        DB::connection('pgsql_owner')->statement('truncate users, audit_events restart identity cascade');
    }

    private function signIn(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::PASSWORD])->assertOk();
    }

    private function signedIn(): bool
    {
        return $this->nextRequest()->getJson('/api/v1/auth/session')->assertOk()->json('authenticated') === true;
    }

    private function sessionId(): string
    {
        return $this->app->make(Session::class)->getId();
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    private function sessionCookie(TestResponse $response): Cookie
    {
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getName() === 'lumret-session') {
                return $cookie;
            }
        }
        $this->fail('The response sets no session cookie.');
    }

    #[Test]
    public function the_session_cookie_is_secure_http_only_lax_and_host_only(): void
    {
        $cookie = $this->sessionCookie($this->getJson('/api/v1/auth/session'));

        $this->assertTrue($cookie->isSecure(), 'Secure outside local development');
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame(Cookie::SAMESITE_LAX, $cookie->getSameSite());
        $this->assertNull($cookie->getDomain(), 'host-only: no Domain attribute');
        $this->assertSame('/', $cookie->getPath());
        // Persistent for the idle timeout, then renewed by every response.
        $this->assertEqualsWithDelta(now()->addMinutes(30)->getTimestamp(), $cookie->getExpiresTime(), 5);
    }

    #[Test]
    public function the_csrf_cookie_is_readable_by_the_spa_but_otherwise_as_strict(): void
    {
        $response = $this->getJson('/api/v1/auth/session');
        $xsrf = null;
        foreach ($response->headers->getCookies() as $cookie) {
            $xsrf = $cookie->getName() === 'XSRF-TOKEN' ? $cookie : $xsrf;
        }

        $this->assertNotNull($xsrf);
        $this->assertFalse($xsrf->isHttpOnly(), 'the SPA echoes it as X-XSRF-TOKEN');
        $this->assertTrue($xsrf->isSecure());
        $this->assertSame(Cookie::SAMESITE_LAX, $xsrf->getSameSite());
        $this->assertNull($xsrf->getDomain());
    }

    #[Test]
    public function signing_in_and_out_each_issue_a_new_session_id(): void
    {
        $this->getJson('/api/v1/auth/session');
        $anonymous = $this->sessionId();

        $this->nextRequest()->signIn();
        $signedIn = $this->sessionId();
        $this->assertNotSame($anonymous, $signedIn, 'session fixation: the pre-login id must not survive sign-in');

        $this->nextRequest()->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertNotSame($signedIn, $this->sessionId());

        // The old signed-in id is worthless afterwards.
        $this->app->make(\Illuminate\Contracts\Auth\Factory::class)->forgetGuards();
        $this->withCookie('lumret-session', $signedIn)->getJson('/api/v1/auth/session')->assertJsonPath('authenticated', false);
    }

    #[Test]
    public function activity_keeps_the_session_alive_and_thirty_idle_minutes_end_it(): void
    {
        $this->signIn();

        $this->travel(29)->minutes();
        $this->assertTrue($this->signedIn());
        $this->travel(29)->minutes();
        $this->assertTrue($this->signedIn(), 'each request restarts the idle clock');

        $this->travel(31)->minutes();
        $this->assertFalse($this->signedIn());
        $this->nextRequest()->postJson('/api/v1/auth/logout')->assertStatus(401);
    }

    #[Test]
    public function a_session_ends_twelve_hours_after_sign_in_however_active(): void
    {
        $this->signIn();

        $elapsed = 0;
        while ($elapsed + 25 < 12 * 60) {
            $this->travel(25)->minutes();
            $elapsed += 25;
            $this->assertTrue($this->signedIn(), "still signed in after {$elapsed} minutes");
        }
        $this->travel(12 * 60 - $elapsed)->minutes(); // exactly 12 h after sign-in, well inside the idle timeout

        $this->assertFalse($this->signedIn());
    }

    #[Test]
    public function the_limits_are_enforced_even_if_the_store_keeps_the_session(): void
    {
        $this->signIn();
        // The store still holds the session (just written), but the last activity was 31 minutes ago: a store whose
        // TTL is longer than ours, or one without TTL, must not keep the session alive.
        $this->app->make(Session::class)->put(SessionAuthenticator::LAST_ACTIVITY_AT, now()->subMinutes(31)->getTimestamp());

        $this->assertFalse($this->signedIn());
    }

    #[Test]
    public function a_signed_in_session_without_timestamps_counts_as_expired(): void
    {
        $this->signIn();
        $session = $this->app->make(Session::class);
        $session->forget([SessionAuthenticator::SIGNED_IN_AT, SessionAuthenticator::LAST_ACTIVITY_AT]);

        $this->assertFalse($this->signedIn());
    }
}
