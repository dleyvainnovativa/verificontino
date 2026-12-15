<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Integrator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IntegratorsController extends Controller
{
    public function index(): View
    {
        $integrators = Integrator::query()
            ->withCount('sessions')
            ->latest()
            ->get();

        return view('admin.integrators.index', ['integrators' => $integrators]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'webhook_url' => ['nullable', 'url', 'max:2048'],
        ]);

        ['integrator' => $integrator, 'api_key' => $apiKey] = Integrator::provision(
            $data['name'],
            $data['webhook_url'] ?? null,
        );

        // Shown once — flash the key so the operator can copy it.
        return redirect()
            ->route('admin.integrators.index')
            ->with('new_api_key', $apiKey)
            ->with('new_integrator', $integrator->name);
    }

    public function toggle(Integrator $integrator): RedirectResponse
    {
        $integrator->update([
            'status' => $integrator->isActive() ? 'disabled' : 'active',
        ]);

        return redirect()->route('admin.integrators.index');
    }
}
