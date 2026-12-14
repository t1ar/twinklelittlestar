<?php

namespace App\Services;

use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as EmptyPaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SearchService
{
    /**
     * @return array{raw: string, scope: string, term: string}
     */
    public function parseQuery(string $raw): array
    {
        $normalized = Str::limit(trim((string) preg_replace('/\s+/u', ' ', $raw)), 100, '');
        $scope = 'all';
        $term = $normalized;

        if (preg_match('/^t\/(.*)$/iu', $normalized, $matches) === 1) {
            $scope = 'communities';
            $term = trim($matches[1]);
        } elseif (preg_match('/^(?:@|u\/)(.*)$/iu', $normalized, $matches) === 1) {
            $scope = 'users';
            $term = trim($matches[1]);
        }

        return [
            'raw' => $normalized,
            'scope' => $scope,
            'term' => $term,
        ];
    }

    public function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    public function countCommunities(string $term): int
    {
        if ($term === '') {
            return 0;
        }

        return $this->communitiesBaseQuery($term)->count();
    }

    public function countUsers(string $term, ?User $viewer): int
    {
        if ($term === '') {
            return 0;
        }

        return $this->usersBaseQuery($term, $viewer)->count();
    }

    public function countPosts(string $term, ?User $viewer): int
    {
        if ($term === '') {
            return 0;
        }

        return $this->postsBaseQuery($term, $viewer)->count();
    }

    /**
     * @return Collection<int, Community>|LengthAwarePaginator<int, Community>
     */
    public function searchCommunities(string $term, int $limit = 15, bool $paginate = false): Collection|LengthAwarePaginator
    {
        if ($term === '') {
            return $paginate ? new EmptyPaginator([], 0, $limit) : collect();
        }

        $query = $this->communitiesBaseQuery($term)
            ->withCount(['members', 'posts']);

        $this->applyCommunityOrdering($query, $term);

        return $paginate
            ? $query->paginate($limit)->withQueryString()
            : $query->limit($limit)->get();
    }

    /**
     * @return Collection<int, User>|LengthAwarePaginator<int, User>
     */
    public function searchUsers(string $term, ?User $viewer, int $limit = 15, bool $paginate = false): Collection|LengthAwarePaginator
    {
        if ($term === '') {
            return $paginate ? new EmptyPaginator([], 0, $limit) : collect();
        }

        $query = $this->usersBaseQuery($term, $viewer)
            ->withCount(['posts', 'comments']);

        $this->applyUserOrdering($query, $term);

        return $paginate
            ? $query->paginate($limit)->withQueryString()
            : $query->limit($limit)->get();
    }

    /**
     * @return Collection<int, Post>|LengthAwarePaginator<int, Post>
     */
    public function searchPosts(string $term, ?User $viewer, int $limit = 15, bool $paginate = false): Collection|LengthAwarePaginator
    {
        if ($term === '') {
            return $paginate ? new EmptyPaginator([], 0, $limit) : collect();
        }

        $query = $this->postsBaseQuery($term, $viewer)
            ->with([
                'user',
                'community',
                'images',
                'flair',
                'poll.options',
                'tierList.tiers',
                'tierList.items',
                'tierList.remixedFromPost:id,title,community_id,status',
            ])
            ->withCount('comments');

        $this->applyPostOrdering($query, $term);

        return $paginate
            ? $query->paginate($limit)->withQueryString()
            : $query->limit($limit)->get();
    }

    /**
     * @return array{
     *     raw: string,
     *     scope: string,
     *     term: string,
     *     communities: array<int, array<string, mixed>>,
     *     users: array<int, array<string, mixed>>,
     *     posts: array<int, array<string, mixed>>
     * }
     */
    public function suggest(string $rawQuery, ?User $viewer): array
    {
        $parsed = $this->parseQuery($rawQuery);
        $term = $parsed['term'];
        $scope = $parsed['scope'];

        if ($term === '') {
            return [
                'raw' => $parsed['raw'],
                'scope' => $scope,
                'term' => '',
                'communities' => [],
                'users' => [],
                'posts' => [],
            ];
        }

        $communities = collect();
        $users = collect();
        $posts = collect();

        if ($scope === 'communities') {
            $communities = $this->searchCommunities($term, 6);
        } elseif ($scope === 'users') {
            $users = $this->searchUsers($term, $viewer, 6);
        } else {
            $communities = $this->searchCommunities($term, 4);
            $users = $this->searchUsers($term, $viewer, 4);
            $posts = $this->searchPosts($term, $viewer, 4);
        }

        return [
            'raw' => $parsed['raw'],
            'scope' => $scope,
            'term' => $term,
            'communities' => $communities->map(fn (Community $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'url' => route('communities.show', $c),
                'avatar_url' => $c->avatar_url,
                'initials' => strtoupper(substr(trim($c->name), 0, 1) ?: 'T'),
                'visibility' => $c->visibility,
                'members_count' => (int) ($c->members_count ?? 0),
                'description' => $c->description ? Str::limit($c->description, 90) : null,
            ])->values()->all(),
            'users' => $users->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'url' => route('users.show', $u),
                'avatar_url' => $u->avatar_url,
                'initials' => $u->initials,
                'is_developer' => $u->isDeveloper(),
                'is_site_banned' => $u->isSiteBanned(),
                'bio' => $u->bio ? Str::limit($u->bio, 90) : null,
            ])->values()->all(),
            'posts' => $posts->map(fn (Post $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'url' => route('posts.show', $p),
                'community_name' => $p->community->name,
                'community_slug' => $p->community->slug,
                'author_name' => $p->user->name,
                'score' => (int) ($p->score ?? 0),
                'comments_count' => (int) ($p->comments_count ?? 0),
                'created_human' => $p->created_at?->diffForHumans(short: true),
            ])->values()->all(),
        ];
    }

    /**
     * @return Builder<Community>
     */
    private function communitiesBaseQuery(string $term): Builder
    {
        $contains = '%'.$this->escapeLike($term).'%';
        $useTrgm = mb_strlen($term) >= 3;

        return Community::query()->where(function (Builder $q) use ($contains, $term, $useTrgm) {
            $q->where('name', 'ILIKE', $contains)
                ->orWhere('slug', 'ILIKE', $contains)
                ->orWhere('description', 'ILIKE', $contains);

            if ($useTrgm) {
                $q->orWhereRaw('word_similarity(?, name) >= 0.28', [$term])
                    ->orWhereRaw('word_similarity(?, slug) >= 0.28', [$term])
                    ->orWhereRaw('similarity(?, name) >= 0.25', [$term])
                    ->orWhereRaw('similarity(?, slug) >= 0.25', [$term])
                    ->orWhereRaw('(description IS NOT NULL AND word_similarity(?, description) >= 0.38)', [$term]);
            }
        });
    }

    /**
     * @param  Builder<Community>  $query
     */
    private function applyCommunityOrdering(Builder $query, string $term): void
    {
        $escaped = $this->escapeLike($term);
        $prefix = $escaped.'%';
        $contains = '%'.$escaped.'%';

        $query->orderByRaw(
            '(
                CASE WHEN LOWER(name) = LOWER(?) OR LOWER(slug) = LOWER(?) THEN 100 ELSE 0 END
                + CASE WHEN name ILIKE ? OR slug ILIKE ? THEN 60 ELSE 0 END
                + CASE WHEN name ILIKE ? OR slug ILIKE ? THEN 35 ELSE 0 END
                + CASE WHEN description ILIKE ? THEN 12 ELSE 0 END
                + GREATEST(word_similarity(?, name), word_similarity(?, slug)) * 45
                + COALESCE(word_similarity(?, description), 0) * 10
            ) DESC',
            [$term, $term, $prefix, $prefix, $contains, $contains, $contains, $term, $term, $term]
        )
            ->orderByDesc('members_count')
            ->orderByDesc('communities.id');
    }

    /**
     * @return Builder<User>
     */
    private function usersBaseQuery(string $term, ?User $viewer): Builder
    {
        $contains = '%'.$this->escapeLike($term).'%';
        $useTrgm = mb_strlen($term) >= 3;

        $query = User::query();

        if (! $viewer?->isDeveloper()) {
            $query->where(function (Builder $q) {
                $q->whereNull('site_banned_at')
                    ->orWhere(function (Builder $exp) {
                        $exp->whereNotNull('site_ban_expires_at')
                            ->where('site_ban_expires_at', '<=', now());
                    });
            });
        }

        return $query->where(function (Builder $q) use ($contains, $term, $useTrgm) {
            $q->where('username', 'ILIKE', $contains)
                ->orWhere('name', 'ILIKE', $contains)
                ->orWhere('bio', 'ILIKE', $contains);

            if ($useTrgm) {
                $q->orWhereRaw('word_similarity(?, username) >= 0.28', [$term])
                    ->orWhereRaw('word_similarity(?, name) >= 0.28', [$term])
                    ->orWhereRaw('similarity(?, username) >= 0.25', [$term])
                    ->orWhereRaw('similarity(?, name) >= 0.25', [$term])
                    ->orWhereRaw('(bio IS NOT NULL AND word_similarity(?, bio) >= 0.38)', [$term]);
            }
        });
    }

    /**
     * @param  Builder<User>  $query
     */
    private function applyUserOrdering(Builder $query, string $term): void
    {
        $escaped = $this->escapeLike($term);
        $prefix = $escaped.'%';
        $contains = '%'.$escaped.'%';

        $query->orderByRaw(
            '(
                CASE WHEN LOWER(username) = LOWER(?) OR LOWER(name) = LOWER(?) THEN 100 ELSE 0 END
                + CASE WHEN username ILIKE ? OR name ILIKE ? THEN 60 ELSE 0 END
                + CASE WHEN username ILIKE ? OR name ILIKE ? THEN 35 ELSE 0 END
                + CASE WHEN bio ILIKE ? THEN 12 ELSE 0 END
                + GREATEST(word_similarity(?, username), word_similarity(?, name)) * 45
                + COALESCE(word_similarity(?, bio), 0) * 8
            ) DESC',
            [$term, $term, $prefix, $prefix, $contains, $contains, $contains, $term, $term, $term]
        )
            ->orderByDesc('is_developer')
            ->orderBy('users.id');
    }

    /**
     * @return Builder<Post>
     */
    private function postsBaseQuery(string $term, ?User $viewer): Builder
    {
        $contains = '%'.$this->escapeLike($term).'%';
        $useTrgm = mb_strlen($term) >= 3;

        $query = Post::query()->approved();

        $this->applyPostVisibilityFilter($query, $viewer);

        return $query->where(function (Builder $q) use ($contains, $term, $useTrgm) {
            $q->where('title', 'ILIKE', $contains)
                ->orWhere('body', 'ILIKE', $contains);

            if ($useTrgm) {
                $q->orWhereRaw('word_similarity(?, title) >= 0.28', [$term])
                    ->orWhereRaw('similarity(?, title) >= 0.25', [$term])
                    ->orWhereRaw('(body IS NOT NULL AND word_similarity(?, body) >= 0.38)', [$term]);
            }
        });
    }

    /**
     * @param  Builder<Post>  $query
     */
    private function applyPostVisibilityFilter(Builder $query, ?User $viewer): void
    {
        if ($viewer?->isDeveloper()) {
            $query->whereHas('community');

            return;
        }

        if ($viewer === null) {
            $query->whereHas('community', fn (Builder $q) => $q->where('visibility', 'public'));

            return;
        }

        $joinedIds = $viewer->communities()->pluck('communities.id');
        $createdIds = Community::where('creator_id', $viewer->id)->pluck('id');
        $accessiblePrivateIds = $joinedIds->merge($createdIds)->unique()->values();
        $bannedIds = $viewer->communityBans()->active()->pluck('community_id');

        $query->whereHas('community', function (Builder $q) use ($accessiblePrivateIds, $bannedIds): void {
            $q->where(function (Builder $inner) use ($accessiblePrivateIds, $bannedIds): void {
                $inner->where('visibility', 'public');

                if ($accessiblePrivateIds->isNotEmpty()) {
                    $inner->orWhere(function (Builder $priv) use ($accessiblePrivateIds, $bannedIds): void {
                        $priv->where('visibility', 'private')
                            ->whereIn('communities.id', $accessiblePrivateIds);

                        if ($bannedIds->isNotEmpty()) {
                            $priv->whereNotIn('communities.id', $bannedIds);
                        }
                    });
                }
            });
        });
    }

    /**
     * @param  Builder<Post>  $query
     */
    private function applyPostOrdering(Builder $query, string $term): void
    {
        $escaped = $this->escapeLike($term);
        $prefix = $escaped.'%';
        $contains = '%'.$escaped.'%';

        $query->orderByRaw(
            '(
                CASE WHEN title ILIKE ? THEN 70 ELSE 0 END
                + CASE WHEN title ILIKE ? THEN 40 ELSE 0 END
                + CASE WHEN body ILIKE ? THEN 15 ELSE 0 END
                + word_similarity(?, title) * 45
                + COALESCE(word_similarity(?, body), 0) * 12
            ) DESC',
            [$prefix, $contains, $contains, $term, $term]
        )
            ->orderByDesc('score')
            ->orderByDesc('posts.created_at');
    }
}
