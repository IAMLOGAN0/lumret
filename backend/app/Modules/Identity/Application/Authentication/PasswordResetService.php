<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Authentication;

use App\Modules\Identity\Application\Invitations\PasswordRejected;
use App\Modules\Identity\Domain\Password\PasswordPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Hashing\Hasher;
use SensitiveParameter;

/**
 * Forgot / reset password (spec S7, R1.2). Requests always look the same to the caller; throttled or unknown
 * requests simply send nothing. Tokens: 256 random bits, single use, 60 minutes, stored as sha256 hex.
 */
final readonly class PasswordResetService
{
    public const int VALID_MINUTES = 60;

    public const int MAX_PER_EMAIL_PER_HOUR = 3;

    public const int MAX_PER_IP_PER_MINUTE = 10;

    public function __construct(
        private AccountRepository $accounts,
        private PasswordResetRepository $resets,
        private PasswordResetMailer $mailer,
        private Hasher $hasher,
        private RateLimiter $limiter,
    ) {}

    public function request(string $email, string $ip): void
    {
        $emailKey = 'reset:email:'.hash('sha256', mb_strtolower(trim($email)));
        $ipKey = 'reset:ip:'.hash('sha256', $ip);
        if ($this->limiter->tooManyAttempts($ipKey, self::MAX_PER_IP_PER_MINUTE)
            || $this->limiter->tooManyAttempts($emailKey, self::MAX_PER_EMAIL_PER_HOUR)) {
            return;
        }
        $this->limiter->hit($ipKey, 60);
        $this->limiter->hit($emailKey, 3600);

        $account = $this->accounts->findByEmail(trim($email));
        if ($account === null || ! $account->active) {
            return;
        }

        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $now = CarbonImmutable::now('UTC');
        $this->resets->create($account->id, hash('sha256', $token), $now->addMinutes(self::VALID_MINUTES));
        $this->accounts->audit('auth.password_reset_requested', $account->id, $now);
        $this->mailer->send($account, $token);
    }

    /**
     * @throws ResetTokenInvalid
     * @throws PasswordRejected
     */
    public function reset(#[SensitiveParameter] string $token, string $email, #[SensitiveParameter] string $password): void
    {
        $this->resets->transaction(function () use ($token, $email, $password): void {
            $now = CarbonImmutable::now('UTC');
            $found = preg_match('/^[A-Za-z0-9_-]{43}$/', $token) === 1 ? $this->resets->findUsable(hash('sha256', $token), $now) : null;
            $account = $found === null ? null : $this->accounts->findById($found->userId);
            if ($found === null || $account === null || ! $account->active
                || mb_strtolower($account->email) !== mb_strtolower(trim($email))) {
                throw ResetTokenInvalid::create();
            }

            $violations = PasswordPolicy::violations($password, $account->email);
            if ($violations !== []) {
                throw PasswordRejected::because($violations);
            }

            $this->accounts->changePassword($account->id, $this->hasher->make($password), $now);
            $this->resets->consume($found, $now);
            $this->accounts->audit('auth.password_reset_completed', $account->id, $now);
        });
    }
}
