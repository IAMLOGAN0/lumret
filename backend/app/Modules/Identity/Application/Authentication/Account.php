<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Authentication;

/**
 * A user as the authentication services see it (spec S1). Never serialised to clients as a whole.
 */
final readonly class Account
{
    public function __construct(
        public int $id,
        public string $publicId,
        public string $email,
        public string $name,
        public string $locale,
        public string $passwordHash,
        public bool $active,
        public bool $isPlatformAdmin,
        public int $authVersion,
    ) {}
}
