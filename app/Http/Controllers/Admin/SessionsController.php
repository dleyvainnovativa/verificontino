<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Models\VerificationSession;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SessionsController extends Controller
{
    public function index(Request $request): View
    {
        $sessions = VerificationSession::query()
            ->with(['integrator', 'result'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('q'), fn ($q) => $q->where('reference', 'like', '%'.$request->string('q').'%'))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.sessions.index', [
            'sessions' => $sessions,
            'statuses' => SessionStatus::cases(),
        ]);
    }

    public function show(string $id): View
    {
        $session = VerificationSession::query()
            ->with(['integrator', 'result', 'media', 'ineData', 'webhookDeliveries'])
            ->findOrFail($id);

        return view('admin.sessions.show', ['session' => $session]);
    }
}
