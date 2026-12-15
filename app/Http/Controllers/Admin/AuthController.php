<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\FirebaseTokenVerifier;
use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Admin login via Firebase. The browser signs in with the Firebase JS SDK and
 * posts the ID token here; we verify it server-side, enforce the email
 * allowlist, and log the operator into the session-based 'admin' guard.
 */
class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function sessionLogin(Request $request, FirebaseTokenVerifier $verifier): JsonResponse
    {
        $request->validate(['id_token' => ['required', 'string']]);

        $firebaseUser = $verifier->verify($request->string('id_token'));

        $allowed = config('verification.admin.allowed_emails', []);
        if (! empty($allowed) && ! in_array($firebaseUser->email, $allowed, true)) {
            abort(403, 'This account is not authorized for the dashboard.');
        }

        $admin = AdminUser::updateOrCreate(
            ['firebase_uid' => $firebaseUser->uid],
            [
                'email' => $firebaseUser->email,
                'name' => $firebaseUser->name,
                'last_login_at' => now(),
            ],
        );

        Auth::guard('admin')->login($admin, remember: true);
        $request->session()->regenerate();

        return response()->json(['ok' => true, 'redirect' => route('admin.dashboard')]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
