<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Authentication;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Platform default reset e-mail (spec S7, R1.2), rendered in the recipient's locale; tenant-customised templates
 * come with message templates in Phase 07.
 */
final class PasswordResetMail extends Mailable
{
    public function __construct(public readonly string $name, public readonly string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('identity.reset_mail.subject'));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.identity.password-reset-text', with: ['name' => $this->name, 'link' => $this->link, 'minutes' => 60]);
    }
}
