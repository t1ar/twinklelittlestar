<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class FeedViewPreference
{
    public const COMPACT = 'compact';

    public const CARD = 'card';

    public const SESSION_KEY = 'feed_view';

    public const COOKIE_KEY = 'twinkle_feed_view';

    private const COOKIE_MINUTES = 60 * 24 * 365;

    public static function resolve(Request $request): string
    {
        $user = $request->user();
        $requested = $request->query('view');

        if (in_array($requested, [self::COMPACT, self::CARD], true)) {
            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $requested);
            }

            Cookie::queue(self::COOKIE_KEY, $requested, self::COOKIE_MINUTES);

            if ($user !== null && $user->feed_view !== $requested) {
                $user->forceFill(['feed_view' => $requested])->save();
            }

            return $requested;
        }

        if ($user !== null && in_array($user->feed_view, [self::COMPACT, self::CARD], true)) {
            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $user->feed_view);
            }

            return $user->feed_view;
        }

        $sessionStored = $request->hasSession()
            ? $request->session()->get(self::SESSION_KEY)
            : null;

        if (in_array($sessionStored, [self::COMPACT, self::CARD], true)) {
            return $sessionStored;
        }

        $cookieStored = $request->cookie(self::COOKIE_KEY);

        if (in_array($cookieStored, [self::COMPACT, self::CARD], true)) {
            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $cookieStored);
            }

            return $cookieStored;
        }

        return self::COMPACT;
    }
}
