<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Invitations;

final readonly class InvitationView
{
    public function __construct(
        public string $tenantName,
        public string $email,
        public bool $accountExists,
    ) {}
}
