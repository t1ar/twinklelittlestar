<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use App\Models\UserBlock;
use App\Services\PollService;
use App\Services\VoteService;
use App\Support\FeedPerPagePreference;
use App\Support\FeedViewPreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserProfileController extends Controller
{
    public function show(Request $request, User $user, VoteService $votes, PollService $polls): View
    {
        $viewer = auth()->user();
        $viewMode = FeedViewPreference::resolve($request);
        $perPage = FeedPerPagePreference::resolve($request);
        $bannedCommunityIds = [];

        $postsQuery = Post::query()
            ->where('user_id', $user->id)
            ->approved()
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
            ->withCount('comments')
            ->latest();

        $this->applyVisibilityFilter($postsQuery, $viewer, $bannedCommunityIds);

        $posts = $postsQuery->paginate($perPage)->withQueryString();
        $postVotes = $votes->userVotesFor($viewer, Post::class, $posts->getCollection()->pluck('id')->all());
        $pollPayloads = $polls->presentForPosts($posts->getCollection(), $viewer);
        $totalKarma = $user->totalKarma();
        $isOwnProfile = $viewer !== null && $viewer->id === $user->id;
        $isBlockedByViewer = $viewer !== null && ! $isOwnProfile && UserBlock::hasBlocked($viewer->id, $user->id);
        $isBlockingViewer = $viewer !== null && ! $isOwnProfile && UserBlock::hasBlocked($user->id, $viewer->id);
        $canMessageUser = $viewer !== null
            && ! $isOwnProfile
            && ! $isBlockedByViewer
            && ! $isBlockingViewer
            && ! $user->isSiteBanned()
            && (bool) ($user->allow_dms ?? true);

        return view('users.show', [
            'profileUser' => $user,
            'posts' => $posts,
            'viewMode' => $viewMode,
            'perPage' => $perPage,
            'postVotes' => $postVotes,
            'pollPayloads' => $pollPayloads,
            'bannedCommunityIds' => $bannedCommunityIds,
            'totalKarma' => $totalKarma,
            'isOwnProfile' => $isOwnProfile,
            'isBlockedByViewer' => $isBlockedByViewer,
            'isBlockingViewer' => $isBlockingViewer,
            'canMessageUser' => $canMessageUser,
        ]);
    }

    /**
     * @param  array<int, bool>  $bannedCommunityIds
     */
    private function applyVisibilityFilter(Builder $postsQuery, ?User $viewer, array &$bannedCommunityIds): void
    {
        if ($viewer?->isDeveloper()) {
            $postsQuery->whereHas('community');

            return;
        }

        if ($viewer === null) {
            $postsQuery->whereHas('community', fn (Builder $q) => $q->where('visibility', 'public'));

            return;
        }

        $joinedIds = $viewer->communities()->pluck('communities.id');
        $createdIds = Community::where('creator_id', $viewer->id)->pluck('id');
        $accessiblePrivateIds = $joinedIds->merge($createdIds)->unique()->values();
        $bannedIds = $viewer->communityBans()->active()->pluck('community_id');
        $bannedCommunityIds = $bannedIds->flip()->all();

        $postsQuery->whereHas('community', function (Builder $q) use ($accessiblePrivateIds, $bannedIds): void {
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
}
