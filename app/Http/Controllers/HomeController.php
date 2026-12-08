<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\Post;

class HomeController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $postsQuery = Post::query()
            ->approved()
            ->with(['user', 'community', 'images'])
            ->latest();

        if ($user === null) {
            $postsQuery->whereHas('community', fn ($q) => $q->where('visibility', 'public'));
        } else {
            $joinedIds = $user->communities()->pluck('communities.id');
            $bannedIds = $user->communityBans()->active()->pluck('community_id');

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

        $popularCommunities = Community::where('visibility', 'public')
            ->withCount(['members', 'posts'])
            ->orderByDesc('posts_count')
            ->orderByDesc('members_count')
            ->take(6)
            ->get();

        return view('home', compact('posts', 'popularCommunities'));
    }
}
