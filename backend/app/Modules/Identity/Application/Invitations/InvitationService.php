<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Invitations;

use App\Modules\Identity\Domain\Invitation\InvitationStatus;
use App\Modules\Identity\Domain\Invitation\InvitationToken;
use App\Modules\Identity\Domain\Password\PasswordPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Hashing\Hasher;
use SensitiveParameter;

/**
 * Invitation lifecycle of the Identity module (PHASE-03 spec S3): issue, show, accept as a new or existing account.
 * Accepting verifies the e-mail (the link was delivered to it) and emits `identity.invitation_accepted`.
 */
final readonly class InvitationService
{
    public function __construct(
        private InvitationRepository $invitations,
        private Hasher $hasher,
    ) {}

    /**
     * @return string the token for the invitation e-mail — returned once, never stored
     */
    public function issue(int $tenantId, string $email, ?int $invitedByUserId): string
    {
        $token = InvitationToken::generate();
        $this->invitations->create(
            $tenantId,
            $email,
            InvitationToken::hash($token),
            $invitedByUserId,
            CarbonImmutable::now('UTC')->addDays(InvitationStatus::VALID_DAYS),
        );

        return $token;
    }

    public function show(string $token): InvitationView
    {
        $invitation = $this->usable($token);

        return new InvitationView($invitation->tenantName, $invitation->email, $this->invitations->findAccount($invitation->email) !== null);
    }

    /**
     * New e-mail → account created from $newAccount. Existing account → $password must sign it in.
     */
    public function accept(string $token, ?NewAccount $newAccount, #[SensitiveParameter] ?string $password): AcceptanceResult
    {
        $found = $this->usable($token);

        return $this->invitations->transaction(function () use ($found, $newAccount, $password): AcceptanceResult {
            $invitation = $this->invitations->lock($found->id);
            $now = CarbonImmutable::now('UTC');
            if (InvitationStatus::of($invitation->expiresAt, $invitation->acceptedAt, $invitation->revokedAt, $now) !== InvitationStatus::Pending) {
                throw InvitationUnavailable::gone();
            }

            $account = $this->invitations->findAccount($invitation->email);
            if ($account !== null) {
                if ($password === null || ! $account->canSignIn || ! $this->hasher->check($password, $account->passwordHash)) {
                    throw InvitationSignInFailed::create();
                }
                if (! $account->emailVerified) {
                    $this->invitations->markEmailVerified($account->id, $now);
                }
                $result = new AcceptanceResult($account->id, false);
            } else {
                if ($newAccount === null) {
                    throw InvitationSignInFailed::create();
                }
                $violations = PasswordPolicy::violations($newAccount->password, $invitation->email);
                if ($violations !== []) {
                    throw PasswordRejected::because($violations);
                }
                $userId = $this->invitations->createAccount(
                    $invitation->email,
                    $newAccount->name,
                    $this->hasher->make($newAccount->password),
                    $newAccount->locale,
                    $now,
                );
                $result = new AcceptanceResult($userId, true);
            }

            $this->invitations->recordAcceptance($invitation, $result->userId, $result->accountCreated, $now);

            return $result;
        });
    }

    private function usable(string $token): InvitationRecord
    {
        if (! InvitationToken::isWellFormed($token)) {
            throw InvitationUnavailable::unknown();
        }
        $invitation = $this->invitations->findByTokenHash(InvitationToken::hash($token));
        if ($invitation === null) {
            throw InvitationUnavailable::unknown();
        }
        $status = InvitationStatus::of($invitation->expiresAt, $invitation->acceptedAt, $invitation->revokedAt, CarbonImmutable::now('UTC'));
        if ($status !== InvitationStatus::Pending) {
            throw InvitationUnavailable::gone();
        }

        return $invitation;
    }
}
