<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Authentication;

final readonly class PasswordResetToken
{
    public function __construct(
        public int $id,
        public int $userId,
    ) {}
}
