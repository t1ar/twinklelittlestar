<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\DevMailbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        if (DevMailbox::isGoogleDevSimulatorEnabled()) {
            return redirect()->route('auth.google.dev');
        }

        if (empty(config('services.google.client_id')) || empty(config('services.google.client_secret'))) {
            abort(404);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, NotificationService $notifications): RedirectResponse
    {
        if (empty(config('services.google.client_id')) || empty(config('services.google.client_secret'))) {
            abort(404);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')->withErrors([
                'login_id' => 'Google sign-in failed or was cancelled. Please try again.',
            ]);
        }

        $googleId = (string) $googleUser->getId();
        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $name = trim((string) ($googleUser->getName() ?: Str::before($email, '@')));
        $raw = method_exists($googleUser, 'getRaw') ? (array) $googleUser->getRaw() : [];
        $emailVerified = (bool) ($raw['email_verified'] ?? $raw['verified_email'] ?? true);

        return $this->loginOrCreateGoogleUser(
            $request,
            $notifications,
            $googleId,
            $email,
            $name,
            $emailVerified
        );
    }

    public function showDevSimulator()
    {
        abort_unless(DevMailbox::isGoogleDevSimulatorEnabled(), 404);

        return view('auth.google-dev');
    }

    public function handleDevSimulator(Request $request, NotificationService $notifications): RedirectResponse
    {
        abort_unless(DevMailbox::isGoogleDevSimulatorEnabled(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'google_id' => ['nullable', 'string', 'max:100'],
            'email_verified' => ['nullable', 'boolean'],
        ]);

        $email = Str::lower(trim($data['email']));
        $googleId = ! empty($data['google_id'])
            ? $data['google_id']
            : 'dev-google-'.substr(sha1($email), 0, 16);

        return $this->loginOrCreateGoogleUser(
            $request,
            $notifications,
            $googleId,
            $email,
            trim($data['name']),
            (bool) ($data['email_verified'] ?? true)
        );
    }

    private function loginOrCreateGoogleUser(
        Request $request,
        NotificationService $notifications,
        string $googleId,
        string $email,
        string $name,
        bool $emailVerified,
    ): RedirectResponse {
        if ($googleId === '' || $email === '') {
            return redirect()->route('login')->withErrors([
                'login_id' => 'Google did not provide a valid email address.',
            ]);
        }

        $user = User::where('google_id', $googleId)->first();

        if ($user === null) {
            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user !== null) {
                if (! $emailVerified) {
                    return redirect()->route('login')->withErrors([
                        'login_id' => 'Your Google email is not verified and cannot be linked automatically.',
                    ]);
                }

                $user->forceFill([
                    'google_id' => $googleId,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            } else {
                $user = User::create([
                    'name' => $name !== '' ? $name : 'Twinkle User',
                    'username' => $this->generateUniqueUsername($email),
                    'email' => $email,
                    'password' => null,
                ]);

                $user->forceFill([
                    'google_id' => $googleId,
                    'email_verified_at' => $emailVerified ? now() : null,
                ])->save();
            }
        }

        if ($user->isSiteBanned()) {
            return redirect()->route('login')->withErrors([
                'login_id' => $user->siteBanMessage(),
            ]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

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

    private function generateUniqueUsername(string $email): string
    {
        $base = Str::lower((string) Str::before($email, '@'));
        $base = preg_replace('/[^a-z0-9_]/', '', $base) ?? '';
        if (strlen($base) < 3) {
            $base = 'star'.($base !== '' ? $base : 'user');
        }
        $base = substr($base, 0, 20);

        $candidate = $base;
        $suffix = 1;
        while (User::whereRaw('LOWER(username) = LOWER(?)', [$candidate])->exists()) {
            $candidate = substr($base, 0, 20 - strlen((string) $suffix)).$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
