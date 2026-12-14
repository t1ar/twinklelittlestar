<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\PollService;
use App\Services\SearchService;
use App\Services\VoteService;
use App\Support\FeedViewPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request, SearchService $search, VoteService $votes, PollService $polls): View
    {
        $viewer = $request->user();
        $rawQuery = (string) $request->query('q', '');
        $parsed = $search->parseQuery($rawQuery);
        $term = $parsed['term'];

        $allowedTabs = ['all', 'communities', 'users', 'posts'];
        $requestedTab = (string) $request->query('tab', '');
        $activeTab = in_array($requestedTab, $allowedTabs, true)
            ? $requestedTab
            : ($parsed['scope'] !== 'all' ? $parsed['scope'] : 'all');

        $viewMode = FeedViewPreference::resolve($request);

        $counts = [
            'communities' => 0,
            'users' => 0,
            'posts' => 0,
        ];

        $communities = collect();
        $users = collect();
        $posts = collect();
        $postVotes = [];
        $pollPayloads = [];
        $bannedCommunityIds = [];

        if ($term !== '') {
            $counts['communities'] = $search->countCommunities($term);
            $counts['users'] = $search->countUsers($term, $viewer);
            $counts['posts'] = $search->countPosts($term, $viewer);

            if ($activeTab === 'all') {
                $communities = $search->searchCommunities($term, 5);
                $users = $search->searchUsers($term, $viewer, 5);
                $posts = $search->searchPosts($term, $viewer, 10);
            } elseif ($activeTab === 'communities') {
                $communities = $search->searchCommunities($term, 15, true);
            } elseif ($activeTab === 'users') {
                $users = $search->searchUsers($term, $viewer, 15, true);
            } elseif ($activeTab === 'posts') {
                $posts = $search->searchPosts($term, $viewer, 15, true);
            }

            $postCollection = method_exists($posts, 'getCollection') ? $posts->getCollection() : $posts;
            if ($postCollection->isNotEmpty()) {
                $postVotes = $votes->userVotesFor($viewer, Post::class, $postCollection->pluck('id')->all());
                $pollPayloads = $polls->presentForPosts($postCollection, $viewer);
                if ($viewer !== null && ! $viewer->isDeveloper()) {
                    $bannedCommunityIds = $viewer->communityBans()->active()->pluck('community_id')->flip()->all();
                }
            }
        }

        return view('search.index', [
            'rawQuery' => $parsed['raw'],
            'term' => $term,
            'scope' => $parsed['scope'],
            'activeTab' => $activeTab,
            'counts' => $counts,
            'communities' => $communities,
            'users' => $users,
            'posts' => $posts,
            'postVotes' => $postVotes,
            'pollPayloads' => $pollPayloads,
            'bannedCommunityIds' => $bannedCommunityIds,
            'viewMode' => $viewMode,
        ]);
    }

    public function suggest(Request $request, SearchService $search): JsonResponse
    {
        $rawQuery = (string) $request->query('q', '');

        return response()->json(
            $search->suggest($rawQuery, $request->user())
        );
    }
}
