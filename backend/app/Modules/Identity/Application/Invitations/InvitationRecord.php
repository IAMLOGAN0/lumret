<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Invitations;

use DateTimeImmutable;

final readonly class InvitationRecord
{
    public function __construct(
        public int $id,
        public int $tenantId,
        public string $tenantName,
        public string $email,
        public DateTimeImmutable $expiresAt,
        public ?DateTimeImmutable $acceptedAt,
        public ?DateTimeImmutable $revokedAt,
    ) {}
}
