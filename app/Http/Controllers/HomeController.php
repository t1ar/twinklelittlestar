<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\Post;

class HomeController extends Controller
{
    public function index()
    {
        $posts = Post::with(['user', 'community', 'images'])
            ->latest()
            ->paginate(15);

        $popularCommunities = Community::withCount(['members', 'posts'])
            ->orderByDesc('posts_count')
            ->orderByDesc('members_count')
            ->take(6)
            ->get();

        return view('home', compact('posts', 'popularCommunities'));
    }
}
