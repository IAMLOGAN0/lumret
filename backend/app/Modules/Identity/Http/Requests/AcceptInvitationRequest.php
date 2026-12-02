<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Application\Invitations\NewAccount;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of POST /api/v1/invitations/{token}/accept: either a new account (name, password, locale) or, when the
 * invited e-mail already has an account, that account's password. Which one applies is decided by the service.
 */
final class AcceptInvitationRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:1', 'max:200'],
            'password' => ['required', 'string', 'max:1024'],
            'locale' => ['sometimes', 'string', 'in:cs,sk,de,hu,pl,en'],
        ];
    }

    public function password(): string
    {
        return $this->string('password')->toString();
    }

    public function newAccount(): ?NewAccount
    {
        $name = trim($this->string('name')->toString());

        return $name === '' ? null : new NewAccount($name, $this->password(), $this->string('locale', 'cs')->toString());
    }
}
