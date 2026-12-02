<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Invitations;

use SensitiveParameter;

/**
 * Validated input for creating an account while accepting an invitation (e-mail comes from the invitation).
 */
final readonly class NewAccount
{
    public function __construct(
        public string $name,
        #[SensitiveParameter]
        public string $password,
        public string $locale,
    ) {}
}
