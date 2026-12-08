<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, NotificationService $notifications): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();
        $prevIp = $user->last_login_ip;
        $prevUa = $user->last_login_user_agent;
        $ip = (string) ($request->ip() ?? 'unknown');
        $ua = Str::limit((string) ($request->userAgent() ?? 'unknown'), 500, '');

        $user->forceFill([
            'last_login_ip' => $ip,
            'last_login_user_agent' => $ua,
        ])->save();

        if (($prevIp !== null || $prevUa !== null) && ($prevIp !== $ip || $prevUa !== $ua)) {
            $notifications->newLoginDetected($user, $ip, $ua);
        }

        return redirect()->intended(route('home', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
