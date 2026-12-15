<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Models\VerificationSession;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $counts = VerificationSession::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [];
        foreach (SessionStatus::cases() as $status) {
            $stats[$status->value] = [
                'label' => $status->label(),
                'total' => (int) ($counts[$status->value] ?? 0),
            ];
        }

        $recent = VerificationSession::with(['integrator', 'result'])
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'total' => (int) $counts->sum(),
            'recent' => $recent,
        ]);
    }
}
