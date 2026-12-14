<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login_id' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $loginId = trim((string) $this->input('login_id'));
        $isEmail = filter_var($loginId, FILTER_VALIDATE_EMAIL) !== false;
        $field = $isEmail ? 'email' : 'username';

        if ($isEmail) {
            $existingUser = User::where('email', $loginId)->first();
            $attemptValue = $loginId;
        } else {
            $normalized = preg_replace('/^(?:u\/|@)+/i', '', $loginId) ?? $loginId;
            $existingUser = User::whereRaw('LOWER(username) = LOWER(?)', [$normalized])->first();
            $attemptValue = $existingUser?->username ?? $normalized;
        }

        if ($existingUser !== null && ! $existingUser->hasPassword()) {
            throw ValidationException::withMessages([
                'login_id' => 'This account uses Google Sign-In. Please continue with Google or use Forgot Password to set a password.',
            ]);
        }

        if (! Auth::attempt([
            $field => $attemptValue,
            'password' => $this->input('password'),
        ], $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'login_id' => trans('auth.failed'),
            ]);
        }

        $user = Auth::user();
        if ($user instanceof User && $user->isSiteBanned()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'login_id' => $user->siteBanMessage(),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login_id' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('login_id')).'|'.$this->ip());
    }
}