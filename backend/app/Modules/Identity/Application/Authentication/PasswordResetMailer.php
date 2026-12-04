<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Authentication;

use SensitiveParameter;

/** Sends the reset e-mail from the platform default template in the account's locale (spec S7, R1.2). */
interface PasswordResetMailer
{
    public function send(Account $account, #[SensitiveParameter] string $token): void;
}
