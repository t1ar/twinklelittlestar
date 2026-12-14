<?php

namespace App\Http\Controllers;

use App\Support\FeedViewPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class UserPreferenceController extends Controller
{
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'theme_mode' => ['nullable', 'in:system,dark,light'],
            'feed_view' => ['nullable', 'in:compact,card'],
            'allow_dms' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $updates = [];

        if (isset($data['theme_mode'])) {
            $updates['theme_mode'] = $data['theme_mode'];
        }

        if ($request->has('allow_dms')) {
            $updates['allow_dms'] = $request->boolean('allow_dms');
        }

        if (isset($data['feed_view'])) {
            $updates['feed_view'] = $data['feed_view'];

            if ($request->hasSession()) {
                $request->session()->put(FeedViewPreference::SESSION_KEY, $data['feed_view']);
            }
            Cookie::queue(FeedViewPreference::COOKIE_KEY, $data['feed_view'], 60 * 24 * 365);
        }

        if ($updates !== []) {
            $user->forceFill($updates)->save();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'theme_mode' => $user->theme_mode ?? 'system',
                'feed_view' => $user->feed_view ?? FeedViewPreference::COMPACT,
                'allow_dms' => (bool) ($user->allow_dms ?? true),
            ]);
        }

        return back()->with('status', 'Preferences saved.');
    }
}
