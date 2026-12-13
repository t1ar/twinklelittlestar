<?php

namespace App\Support;

use Illuminate\Http\Request;

class FeedViewPreference
{
    public const COMPACT = 'compact';

    public const CARD = 'card';

    public const SESSION_KEY = 'feed_view';

    public static function resolve(Request $request): string
    {
        $requested = $request->query('view');

        if (in_array($requested, [self::COMPACT, self::CARD], true)) {
            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $requested);
            }

            return $requested;
        }

        $stored = $request->hasSession()
            ? $request->session()->get(self::SESSION_KEY, self::COMPACT)
            : self::COMPACT;

        return in_array($stored, [self::COMPACT, self::CARD], true)
            ? $stored
            : self::COMPACT;
    }
}
