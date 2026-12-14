<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request, NotificationService $notifications): RedirectResponse
    {
        $user = $request->user();
        $hasPassword = $user->hasPassword();

        $rules = [
            'password' => ['required', Password::defaults(), 'confirmed'],
        ];

        if ($hasPassword) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $validated = $request->validateWithBag('updatePassword', $rules);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $notifications->passwordChanged($user);

        return back()->with('status', $hasPassword ? 'password-updated' : 'password-set');
    }
}
