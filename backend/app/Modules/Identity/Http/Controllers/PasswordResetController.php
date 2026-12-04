<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\Authentication\PasswordResetService;
use App\Modules\Identity\Http\Requests\ForgotPasswordRequest;
use App\Modules\Identity\Http\Requests\ResetPasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** Spec S7: forgot answers the same for every e-mail; reset never signs in. */
final readonly class PasswordResetController
{
    public function __construct(private PasswordResetService $resets) {}

    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        $this->resets->request($request->string('email')->toString(), (string) $request->ip());

        return new JsonResponse(['status' => 'accepted'], 202);
    }

    public function reset(ResetPasswordRequest $request): Response
    {
        $this->resets->reset(
            $request->string('token')->toString(),
            $request->string('email')->toString(),
            $request->string('password')->toString(),
        );

        return new Response(status: 204);
    }
}
