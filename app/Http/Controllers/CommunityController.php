<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\CommunityJoinRequest;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CommunityController extends Controller
{
    public function index()
    {
        $communities = Community::withCount(['members', 'posts'])->latest()->paginate(12);

        return view('communities.index', compact('communities'));
    }

    public function create()
    {
        return view('communities.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:50', 'unique:communities,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'visibility' => ['nullable', 'in:public,private'],
            'require_post_approval' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug($data['name']);

        if (Community::where('slug', $slug)->exists()) {
            return back()->withErrors(['name' => 'That name is too similar to an existing community.'])->withInput();
        }

        $community = Community::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'creator_id' => $request->user()->id,
            'visibility' => $data['visibility'] ?? 'public',
            'require_post_approval' => (bool) ($data['require_post_approval'] ?? false),
        ]);

        // the creator automatically becomes an Admin
        $community->members()->attach($request->user()->id, ['role' => 'admin']);

        return redirect()->route('communities.show', $community);
    }

    public function show(Community $community)
    {
        $user = auth()->user();
        $isMember = $community->isMember($user);
        $isCreator = $community->isCreator($user);
        $isAdmin = $community->isAdmin($user);
        $activeBan = $community->activeBanFor($user);
        $isBanned = $activeBan !== null;
        $canViewContent = $community->canViewContent($user);
        $canManage = $community->hasAnyModPermission($user);
        $canCreatePost = $community->canCreatePost($user);

        $joinRequest = null;
        $posts = null;
        $myUnapprovedPosts = collect();
        $badgesByUser = [];

        if (! $canViewContent) {
            if ($user !== null) {
                $joinRequest = $community->joinRequests()->where('user_id', $user->id)->first();
            }
        } else {
            $posts = $community->posts()
                ->approved()
                ->with(['user', 'images'])
                ->latest()
                ->paginate(15);

            if ($user !== null) {
                $myUnapprovedPosts = $community->posts()
                    ->where('user_id', $user->id)
                    ->whereIn('status', ['pending', 'rejected'])
                    ->latest()
                    ->get();
            }

            $badgesByUser = $community->roleBadgesForUsers(
                $posts->getCollection()->pluck('user_id')->all()
            );
        }

        return view('communities.show', compact(
            'community',
            'posts',
            'isMember',
            'isCreator',
            'isAdmin',
            'activeBan',
            'isBanned',
            'canViewContent',
            'canManage',
            'canCreatePost',
            'joinRequest',
            'myUnapprovedPosts',
            'badgesByUser',
        ));
    }

    public function join(Request $request, Community $community, NotificationService $notifications)
    {
        $user = $request->user();

        abort_if($community->isBanned($user), 403, 'You are banned from this community.');

        if ($community->isMember($user)) {
            return back();
        }

        if ($community->isPrivate()) {
            CommunityJoinRequest::updateOrCreate(
                ['community_id' => $community->id, 'user_id' => $user->id],
                ['status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null]
            );

            $notifications->joinRequestSubmitted($community, $user);

            return back()->with('status', 'Join request sent.');
        }

        $community->members()->syncWithoutDetaching([$user->id => ['role' => 'user']]);

        return back();
    }

    public function leave(Request $request, Community $community)
    {
        $user = $request->user();

        abort_if($community->isCreator($user), 403, 'The community creator cannot leave.');

        $community->detachUserRoles($user->id);
        $community->members()->detach($user->id);

        return back();
    }
}
