<?php

declare(strict_types=1);

namespace App\Modules\Identity;

use App\Modules\Identity\Application\Authentication\AccountRepository;
use App\Modules\Identity\Application\Authentication\PasswordResetMailer;
use App\Modules\Identity\Application\Authentication\PasswordResetRepository;
use App\Modules\Identity\Application\Invitations\InvitationRepository;
use App\Modules\Identity\Domain\Invitation\InvitationToken;
use App\Modules\Identity\Http\Authentication\IdentityUserProvider;
use App\Modules\Identity\Infrastructure\Authentication\DatabaseAccountRepository;
use App\Modules\Identity\Infrastructure\Authentication\DatabasePasswordResetRepository;
use App\Modules\Identity\Infrastructure\Authentication\MailPasswordResetMailer;
use App\Modules\Identity\Infrastructure\Invitations\DatabaseInvitationRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Database\DatabaseManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $platform = static fn (Application $app): \Illuminate\Database\ConnectionInterface => $app->make(DatabaseManager::class)->connection('pgsql_platform');
        $this->app->bind(AccountRepository::class, static fn (Application $app): AccountRepository => new DatabaseAccountRepository($platform($app)));
        $this->app->bind(PasswordResetRepository::class, static fn (Application $app): PasswordResetRepository => new DatabasePasswordResetRepository($platform($app)));
        $this->app->bind(PasswordResetMailer::class, static fn (Application $app): PasswordResetMailer => new MailPasswordResetMailer(
            $app->make(Mailer::class),
            $app->make(\Illuminate\Contracts\Config\Repository::class)->string('app.url'),
        ));

        $this->app->bind(
            InvitationRepository::class,
            static fn (Application $app): InvitationRepository => new DatabaseInvitationRepository(
                $app->make(DatabaseManager::class)->connection('pgsql_platform'),
            ),
        );
    }

    public function boot(): void
    {
        // Session guard "web" → provider "identity" (config/auth.php): users by id through the platform role.
        Auth::provider('identity', static fn (Application $app): IdentityUserProvider => new IdentityUserProvider(
            $app->make(AccountRepository::class),
            $app->make(Hasher::class),
        ));
        // F-004: password confirmation, 5 attempts per minute per session user.
        RateLimiter::for('confirm-password', static function (Request $request): Limit {
            $user = $request->user();
            $id = $user instanceof \Illuminate\Contracts\Auth\Authenticatable ? $user->getAuthIdentifier() : null;

            return Limit::perMinute(5)->by('confirm:'.(is_scalar($id) ? (string) $id : 'ip:'.$request->ip()));
        });
        // Reset form: 10 submissions per minute per IP (spec S7).
        RateLimiter::for('reset-password', static fn (Request $request): Limit => Limit::perMinute(10)->by('reset-submit:'.$request->ip()));

        // Invitation pages: 30 reads per minute per IP; accepting (which may check a password): 5 per minute per
        // IP and token, so an invitation link cannot be used to guess an existing account's password (spec S3/S4).
        RateLimiter::for('invitation-read', static fn (Request $request): Limit => Limit::perMinute(30)->by('ip:'.$request->ip()));
        RateLimiter::for('invitation-accept', static function (Request $request): Limit {
            $token = $request->route('token');

            return Limit::perMinute(5)->by('ip:'.$request->ip().'|inv:'.InvitationToken::hash(is_string($token) ? $token : ''));
        });
    }
}
