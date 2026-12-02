<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Identity;

use App\Modules\Identity\Domain\Invitation\InvitationStatus;
use App\Modules\Identity\Domain\Invitation\InvitationToken;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class InvitationTest extends TestCase
{
    #[Test]
    public function tokens_are_43_url_safe_characters_and_hash_to_hex(): void
    {
        $token = InvitationToken::generate();

        $this->assertTrue(InvitationToken::isWellFormed($token));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', InvitationToken::hash($token));
        $this->assertNotSame($token, InvitationToken::generate());
        $this->assertFalse(InvitationToken::isWellFormed($token.'x'));
        $this->assertFalse(InvitationToken::isWellFormed('../../etc/passwd'));
    }

    #[Test]
    public function status_precedence_is_accepted_revoked_expired_pending(): void
    {
        $now = new DateTimeImmutable('2026-12-02 12:00:00');
        $future = $now->modify('+1 day');
        $past = $now->modify('-1 day');

        $this->assertSame(InvitationStatus::Pending, InvitationStatus::of($future, null, null, $now));
        $this->assertSame(InvitationStatus::Expired, InvitationStatus::of($now, null, null, $now), 'expiry instant counts as expired');
        $this->assertSame(InvitationStatus::Revoked, InvitationStatus::of($past, null, $past, $now));
        $this->assertSame(InvitationStatus::Accepted, InvitationStatus::of($past, $past, $past, $now));
    }
}
