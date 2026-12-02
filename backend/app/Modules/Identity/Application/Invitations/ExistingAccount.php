<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Invitations;

final readonly class ExistingAccount
{
    public function __construct(
        public int $id,
        public string $passwordHash,
        public bool $canSignIn,
        public bool $emailVerified,
    ) {}
}
