<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\RecentActivityService;
use App\Services\VoteService;
use App\Support\FeedViewPreference;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request, RecentActivityService $recentActivity, VoteService $votes)
    {
        $user = auth()->user();
        $viewMode = FeedViewPreference::resolve($request);

        $postsQuery = Post::query()
            ->approved()
            ->with(['user', 'community', 'images'])
            ->withCount('comments')
            ->latest();

        $bannedCommunityIds = [];

        if ($user === null) {
            $postsQuery->whereHas('community', fn ($q) => $q->where('visibility', 'public'));
        } else {
            $joinedIds = $user->communities()->pluck('communities.id');
            $bannedIds = $user->communityBans()->active()->pluck('community_id');
            $bannedCommunityIds = $bannedIds->flip()->all();

            $postsQuery->whereHas('community', function ($q) use ($joinedIds, $bannedIds) {
                $q->where(function ($inner) use ($joinedIds, $bannedIds) {
                    $inner->where('visibility', 'public');

                    if ($joinedIds->isNotEmpty()) {
                        $inner->orWhere(function ($priv) use ($joinedIds, $bannedIds) {
                            $priv->where('visibility', 'private')
                                ->whereIn('communities.id', $joinedIds);
                            if ($bannedIds->isNotEmpty()) {
                                $priv->whereNotIn('communities.id', $bannedIds);
                            }
                        });
                    }
                });
            });
        }

        $posts = $postsQuery->paginate(15);

        $recentPosts = $recentActivity->recentPosts($user, 5);
        $postVotes = $votes->userVotesFor($user, Post::class, $posts->getCollection()->pluck('id')->all());

        return view('home', compact('posts', 'recentPosts', 'postVotes', 'bannedCommunityIds', 'viewMode'));
    }
}
