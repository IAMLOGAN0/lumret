<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\Authentication\Account;
use App\Modules\Identity\Application\Authentication\AccountRepository;
use App\Modules\Identity\Application\Authentication\LoginService;
use App\Modules\Identity\Http\Requests\ConfirmPasswordRequest;
use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Http\SessionAuthenticator;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * Session sign-in for the staff SPA (spec S4, S5, DEC-019).
 */
final readonly class AuthController
{
    public function __construct(
        private LoginService $login,
        private SessionAuthenticator $sessions,
        private AccountRepository $accounts,
        private Hasher $hasher,
    ) {}

    /** Current session; also hands the SPA its CSRF cookie (XSRF-TOKEN). */
    public function session(): JsonResponse
    {
        $user = $this->sessions->user();

        return new JsonResponse($user === null
            ? ['authenticated' => false]
            : ['authenticated' => true, 'user' => self::userBody($user->account)]);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $account = $this->login->attempt(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            (string) $request->ip(),
        );
        $this->sessions->signIn($request, $account);

        return new JsonResponse(['user' => self::userBody($account)]);
    }

    public function logout(Request $request): Response
    {
        $user = $this->sessions->user();
        $this->sessions->signOut($request);
        if ($user !== null) {
            $this->accounts->audit('auth.logged_out', $user->account->id, CarbonImmutable::now('UTC'));
        }

        return new Response(status: 204);
    }

    /** F-004: re-enter the password before sensitive actions; valid 15 minutes. */
    public function confirmPassword(ConfirmPasswordRequest $request): Response
    {
        $user = $this->sessions->user();
        if ($user === null || ! $this->hasher->check($request->string('password')->toString(), $user->account->passwordHash)) {
            throw ValidationException::withMessages(['password' => ['password.incorrect']]);
        }
        $request->session()->put(SessionAuthenticator::PASSWORD_CONFIRMED_AT, CarbonImmutable::now('UTC')->getTimestamp());

        return new Response(status: 204);
    }

    /**
     * @return array{id: string, email: string, name: string, locale: string, is_platform_admin: bool}
     */
    public static function userBody(Account $account): array
    {
        return [
            'id' => $account->publicId,
            'email' => $account->email,
            'name' => $account->name,
            'locale' => $account->locale,
            'is_platform_admin' => $account->isPlatformAdmin,
        ];
    }
}
