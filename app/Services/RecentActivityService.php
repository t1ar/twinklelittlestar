<?php

namespace App\Services;

use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class RecentActivityService
{
    public const COMMUNITIES_KEY = 'recent_communities';

    public const POSTS_KEY = 'recent_posts';

    public const MAX_ITEMS = 5;

    public function recordCommunity(Request $request, Community $community): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $ids = $this->prependUniqueId(
            (array) $request->session()->get(self::COMMUNITIES_KEY, []),
            $community->id
        );

        $request->session()->put(self::COMMUNITIES_KEY, $ids);
    }

    public function recordPost(Request $request, Post $post): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $ids = $this->prependUniqueId(
            (array) $request->session()->get(self::POSTS_KEY, []),
            $post->id
        );

        $request->session()->put(self::POSTS_KEY, $ids);
    }

    public function clearCommunities(Request $request): void
    {
        if ($request->hasSession()) {
            $request->session()->forget(self::COMMUNITIES_KEY);
        }
    }

    public function clearPosts(Request $request): void
    {
        if ($request->hasSession()) {
            $request->session()->forget(self::POSTS_KEY);
        }
    }

    /**
     * @return Collection<int, Community>
     */
    public function recentCommunities(?User $user, int $limit = self::MAX_ITEMS): Collection
    {
        $ids = $this->normalizeIds((array) session(self::COMMUNITIES_KEY, []));
        if ($ids === []) {
            return collect();
        }

        $communities = Community::whereIn('id', $ids)
            ->withCount(['members', 'posts'])
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(fn (int $id) => $communities->get($id))
            ->filter(fn (?Community $community) => $community !== null && $community->canViewContent($user))
            ->take($limit)
            ->values();
    }

    /**
     * @return Collection<int, Post>
     */
    public function recentPosts(?User $user, int $limit = self::MAX_ITEMS): Collection
    {
        $ids = $this->normalizeIds((array) session(self::POSTS_KEY, []));
        if ($ids === []) {
            return collect();
        }

        $posts = Post::approved()
            ->whereIn('id', $ids)
            ->with(['community', 'images'])
            ->withCount('comments')
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(fn (int $id) => $posts->get($id))
            ->filter(fn (?Post $post) => $post !== null && $post->community !== null && $post->community->canViewContent($user))
            ->take($limit)
            ->values();
    }

    /**
     * @param  array<int, mixed>  $existing
     * @return array<int, int>
     */
    private function prependUniqueId(array $existing, int $id): array
    {
        $ids = $this->normalizeIds($existing);
        array_unshift($ids, $id);

        return array_slice(array_values(array_unique($ids)), 0, self::MAX_ITEMS);
    }

    /**
     * @param  array<int, mixed>  $raw
     * @return array<int, int>
     */
    private function normalizeIds(array $raw): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $raw), fn (int $id) => $id > 0)));
    }
}
