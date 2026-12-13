<?php

namespace App\Services;

use App\Models\Community;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CommunityPresenceService
{
    public const TTL_SECONDS = 900;

    public function touch(Request $request, Community $community): int
    {
        $key = $this->cacheKey($community);
        $now = now()->timestamp;
        $entries = $this->pruneExpired($this->readEntries($key), $now);

        $entries[$this->visitorKey($request)] = $now;

        Cache::put($key, $entries, self::TTL_SECONDS);

        return count($entries);
    }

    public function onlineCount(Community $community): int
    {
        $key = $this->cacheKey($community);
        $raw = $this->readEntries($key);
        $pruned = $this->pruneExpired($raw, now()->timestamp);

        if (count($pruned) !== count($raw)) {
            if ($pruned === []) {
                Cache::forget($key);
            } else {
                Cache::put($key, $pruned, self::TTL_SECONDS);
            }
        }

        return count($pruned);
    }

    private function cacheKey(Community $community): string
    {
        return "community_presence:{$community->id}";
    }

    private function visitorKey(Request $request): string
    {
        if ($request->user() !== null) {
            return 'u:'.$request->user()->id;
        }

        if ($request->hasSession() && $request->session()->getId() !== '') {
            return 's:'.$request->session()->getId();
        }

        return 'ip:'.sha1((string) $request->ip());
    }

    /**
     * @return array<string, int>
     */
    private function readEntries(string $key): array
    {
        $value = Cache::get($key, []);

        return is_array($value) ? $value : [];
    }

    /**
     * @param  array<string, mixed>  $entries
     * @return array<string, int>
     */
    private function pruneExpired(array $entries, int $now): array
    {
        $cutoff = $now - self::TTL_SECONDS;
        $pruned = [];

        foreach ($entries as $visitor => $timestamp) {
            $ts = (int) $timestamp;
            if (is_string($visitor) && $ts >= $cutoff) {
                $pruned[$visitor] = $ts;
            }
        }

        return $pruned;
    }
}
