<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\NotificationService;
use App\Services\ProfileMediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, NotificationService $notifications, ProfileMediaService $media): RedirectResponse
    {
        $user = $request->user();
        $oldEmail = $user->email;
        $validated = $request->validated();

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'bio' => $validated['bio'] ?? null,
        ]);

        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        if ($request->boolean('remove_avatar') && ! $request->hasFile('avatar')) {
            $media->delete($user->avatar);
            $user->avatar = null;
        } elseif ($request->hasFile('avatar')) {
            $user->avatar = $media->storeAvatar(
                $request->file('avatar'),
                "users/{$user->id}",
                $user->avatar,
                'avatar',
            );
        }

        if ($request->boolean('remove_banner') && ! $request->hasFile('banner')) {
            $media->delete($user->banner);
            $user->banner = null;
        } elseif ($request->hasFile('banner')) {
            $user->banner = $media->storeBanner(
                $request->file('banner'),
                "users/{$user->id}",
                $user->banner,
                'banner',
            );
        }

        $user->save();

        if ($emailChanged) {
            $notifications->emailChanged($user, $oldEmail);
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function updateMedia(Request $request, ProfileMediaService $media): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'avatar' => ProfileMediaService::imageRules(),
            'banner' => ProfileMediaService::imageRules(),
            'remove_avatar' => ['nullable', 'boolean'],
            'remove_banner' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('remove_avatar') && ! $request->hasFile('avatar')) {
            $media->delete($user->avatar);
            $user->avatar = null;
        } elseif ($request->hasFile('avatar')) {
            $user->avatar = $media->storeAvatar(
                $request->file('avatar'),
                "users/{$user->id}",
                $user->avatar,
                'avatar',
            );
        }

        if ($request->boolean('remove_banner') && ! $request->hasFile('banner')) {
            $media->delete($user->banner);
            $user->banner = null;
        } elseif ($request->hasFile('banner')) {
            $user->banner = $media->storeBanner(
                $request->file('banner'),
                "users/{$user->id}",
                $user->banner,
                'banner',
            );
        }

        $user->save();

        return back()->with('status', 'Profile media updated.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
