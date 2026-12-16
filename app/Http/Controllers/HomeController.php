<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\Post;
use App\Services\PollService;
use App\Services\RecentActivityService;
use App\Services\VoteService;
use App\Support\FeedPerPagePreference;
use App\Support\FeedViewPreference;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request, RecentActivityService $recentActivity, VoteService $votes, PollService $polls)
    {
        $user = auth()->user();
        $viewMode = FeedViewPreference::resolve($request);
        $perPage = FeedPerPagePreference::resolve($request);
        $requestedFeed = (string) $request->query('feed', 'latest');
        $activeFeed = ($user !== null && $requestedFeed === 'followed') ? 'followed' : 'latest';

        $postsQuery = Post::query()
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

        $bannedCommunityIds = [];
        $hasFollowedCommunities = false;

        if ($user === null) {
            $postsQuery->whereHas('community', fn ($q) => $q->where('visibility', 'public'));
        } else {
            $joinedIds = $user->communities()->pluck('communities.id');
            $createdIds = Community::where('creator_id', $user->id)->pluck('id');
            $followedIds = $joinedIds->merge($createdIds)->unique()->values();
            $hasFollowedCommunities = $followedIds->isNotEmpty();

            $bannedIds = $user->isDeveloper()
                ? collect()
                : $user->communityBans()->active()->pluck('community_id');
            $bannedCommunityIds = $bannedIds->flip()->all();

            if ($activeFeed === 'followed') {
                if ($followedIds->isEmpty()) {
                    $postsQuery->whereRaw('1 = 0');
                } else {
                    $postsQuery->whereHas('community')
                        ->whereIn('community_id', $followedIds);
                    if ($bannedIds->isNotEmpty()) {
                        $postsQuery->whereNotIn('community_id', $bannedIds);
                    }
                }
            } else {
                $postsQuery->whereHas('community', function ($q) use ($followedIds, $bannedIds) {
                    $q->where(function ($inner) use ($followedIds, $bannedIds) {
                        $inner->where('visibility', 'public');

                        if ($followedIds->isNotEmpty()) {
                            $inner->orWhere(function ($priv) use ($followedIds, $bannedIds) {
                                $priv->where('visibility', 'private')
                                    ->whereIn('communities.id', $followedIds);
                                if ($bannedIds->isNotEmpty()) {
                                    $priv->whereNotIn('communities.id', $bannedIds);
                                }
                            });
                        }
                    });
                });
            }
        }

        $posts = $postsQuery->paginate($perPage)->withQueryString();

        $recentPosts = $recentActivity->recentPosts($user, 5);
        $postVotes = $votes->userVotesFor($user, Post::class, $posts->getCollection()->pluck('id')->all());
        $pollPayloads = $polls->presentForPosts($posts->getCollection(), $user);

        return view('home', compact(
            'posts',
            'recentPosts',
            'postVotes',
            'pollPayloads',
            'bannedCommunityIds',
            'viewMode',
            'perPage',
            'activeFeed',
            'hasFollowedCommunities',
        ));
    }
}
