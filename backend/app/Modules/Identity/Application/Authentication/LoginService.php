<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Authentication;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Hashing\Hasher;
use SensitiveParameter;

/**
 * Password sign-in (spec S4). Throttles failures per e-mail+IP (5/min, R1.1) and per IP (20/min); a throttled
 * request is refused even with the right password. Unknown e-mails cost one hash verification like known ones, so
 * the answer and its timing do not reveal which accounts exist. Cache keys hold hashes, never e-mails.
 */
final readonly class LoginService
{
    public const int MAX_PER_EMAIL_AND_IP = 5;

    public const int MAX_PER_IP = 20;

    public function __construct(
        private AccountRepository $accounts,
        private Hasher $hasher,
        private RateLimiter $limiter,
    ) {}

    /**
     * @throws InvalidCredentials
     * @throws TooManyAttempts
     */
    public function attempt(string $email, #[SensitiveParameter] string $password, string $ip): Account
    {
        $emailKey = 'login:email-ip:'.hash('sha256', mb_strtolower(trim($email)).'|'.$ip);
        $ipKey = 'login:ip:'.hash('sha256', $ip);
        foreach ([[$emailKey, self::MAX_PER_EMAIL_AND_IP], [$ipKey, self::MAX_PER_IP]] as [$key, $max]) {
            if ($this->limiter->tooManyAttempts($key, $max)) {
                throw TooManyAttempts::retryAfter($this->limiter->availableIn($key));
            }
        }

        $account = $this->accounts->findByEmail(trim($email));
        $passwordMatches = $this->hasher->check($password, $account->passwordHash ?? self::dummyHash($this->hasher));
        $now = CarbonImmutable::now('UTC');

        if ($account === null || ! $passwordMatches || ! $account->active) {
            $this->limiter->hit($emailKey, 60);
            $this->limiter->hit($ipKey, 60);
            $this->accounts->audit('auth.login_failed', null, $now);

            throw InvalidCredentials::create();
        }

        $this->limiter->clear($emailKey);
        if ($this->hasher->needsRehash($account->passwordHash)) {
            $this->accounts->replacePasswordHash($account->id, $this->hasher->make($password));
        }
        $this->accounts->recordLogin($account->id, $now);
        $this->accounts->audit('auth.login_succeeded', $account->id, $now);

        return $account;
    }

    /** A real argon2id hash of a random string, made once per process, verified when the e-mail is unknown. */
    private static function dummyHash(Hasher $hasher): string
    {
        static $hash = null;
        if (! is_string($hash)) {
            $hash = $hasher->make(bin2hex(random_bytes(16)));
        }

        return $hash;
    }
}
