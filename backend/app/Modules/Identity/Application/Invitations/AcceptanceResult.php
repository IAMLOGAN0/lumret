<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Invitations;

final readonly class AcceptanceResult
{
    public function __construct(
        public int $userId,
        public bool $accountCreated,
    ) {}
}
