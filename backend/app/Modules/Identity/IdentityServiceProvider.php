<?php

declare(strict_types=1);

namespace App\Modules\Identity;

use App\Modules\Identity\Application\Invitations\InvitationRepository;
use App\Modules\Identity\Domain\Invitation\InvitationToken;
use App\Modules\Identity\Infrastructure\Invitations\DatabaseInvitationRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            InvitationRepository::class,
            static fn (Application $app): InvitationRepository => new DatabaseInvitationRepository(
                $app->make(DatabaseManager::class)->connection('pgsql_platform'),
            ),
        );
    }

    public function boot(): void
    {
        // Invitation pages: 30 reads per minute per IP; accepting (which may check a password): 5 per minute per
        // IP and token, so an invitation link cannot be used to guess an existing account's password (spec S3/S4).
        RateLimiter::for('invitation-read', static fn (Request $request): Limit => Limit::perMinute(30)->by('ip:'.$request->ip()));
        RateLimiter::for('invitation-accept', static function (Request $request): Limit {
            $token = $request->route('token');

            return Limit::perMinute(5)->by('ip:'.$request->ip().'|inv:'.InvitationToken::hash(is_string($token) ? $token : ''));
        });
    }
}
