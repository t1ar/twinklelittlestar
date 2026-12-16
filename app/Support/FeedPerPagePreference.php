<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class FeedPerPagePreference
{
    public const DEFAULT = 15;

    /** @var array<int, int> */
    public const ALLOWED = [10, 15, 25, 50];

    public const SESSION_KEY = 'feed_per_page';

    public const COOKIE_KEY = 'twinkle_feed_per_page';

    private const COOKIE_MINUTES = 60 * 24 * 365;

    public static function resolve(Request $request): int
    {
        $requested = self::parseAllowed($request->query('per_page'));

        if ($requested !== null) {
            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $requested);
            }

            Cookie::queue(self::COOKIE_KEY, (string) $requested, self::COOKIE_MINUTES);

            return $requested;
        }

        $sessionStored = $request->hasSession()
            ? self::parseAllowed($request->session()->get(self::SESSION_KEY))
            : null;

        if ($sessionStored !== null) {
            return $sessionStored;
        }

        $cookieStored = self::parseAllowed($request->cookie(self::COOKIE_KEY));

        if ($cookieStored !== null) {
            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $cookieStored);
            }

            return $cookieStored;
        }

        return self::DEFAULT;
    }

    private static function parseAllowed(mixed $value): ?int
    {
        if (is_int($value)) {
            return in_array($value, self::ALLOWED, true) ? $value : null;
        }

        if (is_string($value) && ctype_digit($value)) {
            $int = (int) $value;

            return in_array($int, self::ALLOWED, true) ? $int : null;
        }

        return null;
    }
}
