<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\Invitations\InvitationService;
use App\Modules\Identity\Http\Requests\AcceptInvitationRequest;
use Illuminate\Http\JsonResponse;

/**
 * Public invitation endpoints (PHASE-03 spec S3). The token is the credential; nothing else is trusted.
 */
final readonly class InvitationController
{
    public function __construct(private InvitationService $invitations) {}

    public function show(string $token): JsonResponse
    {
        $view = $this->invitations->show($token);

        return new JsonResponse([
            'tenant_name' => $view->tenantName,
            'email' => $view->email,
            'account_exists' => $view->accountExists,
        ]);
    }

    public function accept(string $token, AcceptInvitationRequest $request): JsonResponse
    {
        $result = $this->invitations->accept($token, $request->newAccount(), $request->password());

        return new JsonResponse(['account_created' => $result->accountCreated], 201);
    }
}
