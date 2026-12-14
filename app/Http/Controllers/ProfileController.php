<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Services\ContentModerationService;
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
    public function update(ProfileUpdateRequest $request, NotificationService $notifications, ProfileMediaService $media, ContentModerationService $moderation): RedirectResponse
    {
        $user = $request->user();
        $oldEmail = $user->email;
        $oldUsername = $user->username;
        $validated = $request->validated();

        $usernameChanged = false;
        $newUsername = null;
        if (array_key_exists('username', $validated) && $validated['username'] !== $user->username) {
            $newUsername = $validated['username'];
            $usernameChanged = true;

            if (! $user->canChangeUsername()) {
                $nextDate = $user->nextUsernameChangeAt()?->format('M j, Y');
                $daysLeft = $user->usernameCooldownDaysRemaining();

                return back()
                    ->withErrors(['username' => "You can change your u/tag again on {$nextDate} ({$daysLeft} ".($daysLeft === 1 ? 'day' : 'days').' remaining).'])
                    ->withInput();
            }

            $duplicateUsername = User::query()
                ->whereRaw('LOWER(username) = LOWER(?)', [$newUsername])
                ->where('id', '!=', $user->id)
                ->exists();

            if ($duplicateUsername) {
                return back()
                    ->withErrors(['username' => 'That u/tag is already taken (tags are case-insensitive).'])
                    ->withInput();
            }
        }

        $moderationTexts = [$validated['name'], $validated['bio'] ?? ''];
        if ($usernameChanged && $newUsername !== null) {
            $moderationTexts[] = $newUsername;
        }

        $moderation->assertAllowed(
            $moderationTexts,
            array_values(array_filter([$request->file('avatar'), $request->file('banner')])),
            $usernameChanged ? 'username' : 'bio',
            [
                'user_id' => $user->id,
                'content_type' => 'profile',
            ]
        );

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'bio' => $validated['bio'] ?? null,
        ]);

        if ($usernameChanged && $newUsername !== null) {
            $user->username = $newUsername;
            $user->username_changed_at = now();
        }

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

        if ($usernameChanged) {
            $notifications->usernameChanged($user, $oldUsername);
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function updateMedia(Request $request, ProfileMediaService $media, ContentModerationService $moderation): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'avatar' => ProfileMediaService::imageRules(),
            'banner' => ProfileMediaService::imageRules(),
            'remove_avatar' => ['nullable', 'boolean'],
            'remove_banner' => ['nullable', 'boolean'],
        ]);

        $moderation->assertAllowed(
            [],
            array_values(array_filter([$request->file('avatar'), $request->file('banner')])),
            'avatar',
            [
                'user_id' => $user->id,
                'content_type' => 'profile',
            ]
        );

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
