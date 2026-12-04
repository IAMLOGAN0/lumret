<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Authentication;

use App\Modules\Identity\Application\Authentication\Account;
use App\Modules\Identity\Application\Authentication\PasswordResetMailer;
use Illuminate\Contracts\Mail\Mailer;
use SensitiveParameter;

final readonly class MailPasswordResetMailer implements PasswordResetMailer
{
    public function __construct(private Mailer $mailer, private string $appUrl) {}

    public function send(Account $account, #[SensitiveParameter] string $token): void
    {
        // Token only in the link: the reset page asks for the e-mail, so addresses never appear in URLs or logs.
        $link = rtrim($this->appUrl, '/').'/reset-password?token='.rawurlencode($token);
        $this->mailer->to($account->email)->send((new PasswordResetMail($account->name, $link))->locale($account->locale));
    }
}
