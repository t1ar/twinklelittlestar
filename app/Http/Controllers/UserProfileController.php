<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use App\Services\VoteService;
use App\Support\FeedViewPreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserProfileController extends Controller
{
    public function show(Request $request, User $user, VoteService $votes): View
    {
        $viewer = auth()->user();
        $viewMode = FeedViewPreference::resolve($request);
        $bannedCommunityIds = [];

        $postsQuery = Post::query()
            ->where('user_id', $user->id)
            ->approved()
            ->with(['user', 'community', 'images'])
            ->withCount('comments')
            ->latest();

        $this->applyVisibilityFilter($postsQuery, $viewer, $bannedCommunityIds);

        $posts = $postsQuery->paginate(15);
        $postVotes = $votes->userVotesFor($viewer, Post::class, $posts->getCollection()->pluck('id')->all());
        $totalKarma = $user->totalKarma();
        $isOwnProfile = $viewer !== null && $viewer->id === $user->id;

        return view('users.show', [
            'profileUser' => $user,
            'posts' => $posts,
            'viewMode' => $viewMode,
            'postVotes' => $postVotes,
            'bannedCommunityIds' => $bannedCommunityIds,
            'totalKarma' => $totalKarma,
            'isOwnProfile' => $isOwnProfile,
        ]);
    }

    /**
     * @param  array<int, bool>  $bannedCommunityIds
     */
    private function applyVisibilityFilter(Builder $postsQuery, ?User $viewer, array &$bannedCommunityIds): void
    {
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
