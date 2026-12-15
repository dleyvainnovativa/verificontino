<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateSessionRequest;
use App\Models\Integrator;
use App\Models\VerificationSession;
use App\Services\SessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The integrator-facing API: create a session, poll it, cancel it.
 * All routes run behind the AuthenticateIntegrator middleware.
 */
class SessionController extends Controller
{
    public function __construct(
        private readonly SessionService $sessions,
    ) {
    }

    public function store(CreateSessionRequest $request): JsonResponse
    {
        $session = $this->sessions->create($this->integrator($request), $request->validated());

        return response()->json([
            'session_id' => $session->id,
            'status' => $session->status->value,
            'verification_url' => route('verification.show', $session),
            'expires_at' => $session->expires_at?->toIso8601String(),
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $session = $this->findForIntegrator($request, $id);

        return response()->json($this->serialize($session));
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        $session = $this->findForIntegrator($request, $id);
        $this->sessions->cancel($session);

        return response()->json($this->serialize($session->refresh()));
    }

    /** @return array<string, mixed> */
    private function serialize(VerificationSession $session): array
    {
        $result = $session->result;

        return [
            'session_id' => $session->id,
            'reference' => $session->reference,
            'status' => $session->status->value,
            'decision' => $result?->decision->value,
            'reason_codes' => $result?->reason_codes ?? [],
            'completed_at' => $session->completed_at?->toIso8601String(),
        ];
    }

    private function integrator(Request $request): Integrator
    {
        return $request->attributes->get('integrator');
    }

    private function findForIntegrator(Request $request, string $id): VerificationSession
    {
        return $this->integrator($request)
            ->sessions()
            ->with('result')
            ->findOrFail($id);
    }
}
