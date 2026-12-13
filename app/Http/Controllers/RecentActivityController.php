<?php

namespace App\Http\Controllers;

use App\Services\RecentActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RecentActivityController extends Controller
{
    public function clearCommunities(Request $request, RecentActivityService $recentActivity): RedirectResponse
    {
        $recentActivity->clearCommunities($request);

        return back();
    }

    public function clearPosts(Request $request, RecentActivityService $recentActivity): RedirectResponse
    {
        $recentActivity->clearPosts($request);

        return back();
    }
}
