<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\CommunityJoinRequest;
use App\Models\Post;
use App\Services\CommunityPresenceService;
use App\Services\ContentModerationService;
use App\Services\NotificationService;
use App\Services\PollService;
use App\Services\ProfileMediaService;
use App\Services\RecentActivityService;
use App\Services\VoteService;
use App\Support\FeedPerPagePreference;
use App\Support\FeedViewPreference;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommunityController extends Controller
{
    public function index()
    {
        $communities = Community::withCount(['members', 'posts'])->latest()->paginate(12);
        $trashedCommunities = auth()->check()
            ? Community::onlyTrashed()
                ->where('creator_id', auth()->id())
                ->with('deletedBy:id,name,username')
                ->withCount(['members', 'posts'])
                ->latest('deleted_at')
                ->get()
            : collect();

        return view('communities.index', compact('communities', 'trashedCommunities'));
    }

    public function create()
    {
        return view('communities.create');
    }

    public function store(Request $request, ProfileMediaService $media, ContentModerationService $moderation)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:50', 'regex:'.Community::NAME_REGEX, 'unique:communities,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'visibility' => ['nullable', 'in:public,private'],
            'require_post_approval' => ['nullable', 'boolean'],
            'avatar' => ProfileMediaService::imageRules(),
            'banner' => ProfileMediaService::imageRules(),
        ], [
            'name.regex' => 'Community name must start with a letter or number and contain only letters, numbers, and underscores with no spaces (e.g., ComName).',
        ]);

        $slug = $data['name'];

        $duplicateExists = Community::withTrashed()
            ->whereRaw('LOWER(slug) = LOWER(?)', [$slug])
            ->orWhereRaw('LOWER(name) = LOWER(?)', [$data['name']])
            ->exists();

        if ($duplicateExists) {
            return back()
                ->withErrors(['name' => 'A community with that name already exists (names are case-insensitive).'])
                ->withInput();
        }

        $moderation->assertAllowed(
            [$data['name'], $data['description'] ?? ''],
            array_values(array_filter([$request->file('avatar'), $request->file('banner')])),
            'description',
            [
                'user_id' => $request->user()->id,
                'content_type' => 'community',
            ]
        );

        $community = Community::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'creator_id' => $request->user()->id,
            'visibility' => $data['visibility'] ?? 'public',
            'require_post_approval' => (bool) ($data['require_post_approval'] ?? false),
        ]);

        $dirty = false;
        if ($request->hasFile('avatar')) {
            $community->avatar = $media->storeAvatar(
                $request->file('avatar'),
                "communities/{$community->id}",
                null,
                'avatar',
            );
            $dirty = true;
        }
        if ($request->hasFile('banner')) {
            $community->banner = $media->storeBanner(
                $request->file('banner'),
                "communities/{$community->id}",
                null,
                'banner',
            );
            $dirty = true;
        }
        if ($dirty) {
            $community->save();
        }

        // the creator automatically becomes an Admin
        $community->members()->attach($request->user()->id, ['role' => 'admin']);

        return redirect()->route('communities.show', $community);
    }

    public function show(Request $request, Community $community, RecentActivityService $recentActivity, CommunityPresenceService $presence, VoteService $votes, PollService $polls)
    {
        $user = auth()->user();

        if ($community->trashed()) {
            if ($user === null || (! $community->isCreator($user) && ! $user->isDeveloper())) {
                abort(404);
            }

            $community->load('deletedBy:id,name,username')->loadCount(['members', 'posts']);

            return view('communities.deleted', [
                'community' => $community,
                'canRestore' => $community->canBeRestoredBy($user),
                'isCreator' => $community->isCreator($user),
                'isDeveloper' => $user->isDeveloper(),
                'purgeAt' => $community->scheduledPurgeAt(),
                'daysRemaining' => $community->daysUntilPurge(),
            ]);
        }

        $viewMode = FeedViewPreference::resolve($request);
        $perPage = FeedPerPagePreference::resolve($request);
        $community->loadCount(['members', 'posts']);
        $isMember = $community->isMember($user);
        $isCreator = $community->isCreator($user);
        $isAdmin = $community->isAdmin($user);
        $activeBan = $community->activeBanFor($user);
        $isBanned = $activeBan !== null;
        $canViewContent = $community->canViewContent($user);
        $canManage = $community->hasAnyModPermission($user);
        $canCreatePost = $community->canCreatePost($user);
        $canVote = $community->canVote($user);
        $canAccessChat = $community->canAccessChat($user);

        $joinRequest = null;
        $posts = null;
        $myUnapprovedPosts = collect();
        $badgesByUser = [];
        $postVotes = [];
        $pollPayloads = [];
        $rules = collect();
        $links = collect();
        $staff = ['owner' => null, 'admins' => collect(), 'moderators' => collect()];
        $flairs = collect();
        $activeFlair = null;

        if (! $canViewContent) {
            if ($user !== null) {
                $joinRequest = $community->joinRequests()->where('user_id', $user->id)->first();
            }
            $onlineCount = $presence->onlineCount($community);
        } else {
            $recentActivity->recordCommunity($request, $community);
            $onlineCount = $presence->touch($request, $community);

            $rules = $community->rules()->get();
            $links = $community->links()->get();
            $staff = $community->staffHierarchy();
            $flairs = $community->flairs()->get();

            if ($request->filled('flair')) {
                $activeFlair = $flairs->firstWhere('id', (int) $request->query('flair'));
            }

            $postsQuery = $community->posts()
                ->approved()
                ->with([
                    'user',
                    'images',
                    'flair',
                    'poll.options',
                    'tierList.tiers',
                    'tierList.items',
                    'tierList.remixedFromPost:id,title,community_id,status',
                ])
                ->withCount('comments')
                ->latest();

            if ($activeFlair !== null) {
                $postsQuery->where('flair_id', $activeFlair->id);
            }

            $posts = $postsQuery->paginate($perPage)->withQueryString();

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
            $postVotes = $votes->userVotesFor(
                $user,
                Post::class,
                $posts->getCollection()->pluck('id')->all()
            );
            $pollPayloads = $polls->presentForPosts($posts->getCollection(), $user);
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
            'canVote',
            'canAccessChat',
            'joinRequest',
            'myUnapprovedPosts',
            'badgesByUser',
            'postVotes',
            'pollPayloads',
            'onlineCount',
            'viewMode',
            'perPage',
            'rules',
            'links',
            'staff',
            'flairs',
            'activeFlair',
        ));
    }

    public function join(Request $request, Community $community, NotificationService $notifications)
    {
        $user = $request->user();

        abort_if($community->isBanned($user), 403, 'You are banned from this community.');

        if ($community->isMember($user)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'already_member',
                    'is_member' => true,
                    'is_pending' => false,
                    'members_count' => $community->members()->count(),
                ]);
            }

            return back();
        }

        if ($community->isPrivate() && ! $user->isDeveloper()) {
            CommunityJoinRequest::updateOrCreate(
                ['community_id' => $community->id, 'user_id' => $user->id],
                ['status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null]
            );

            $notifications->joinRequestSubmitted($community, $user);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'pending',
                    'is_member' => false,
                    'is_pending' => true,
                    'members_count' => $community->members()->count(),
                ]);
            }

            return back()->with('status', 'Join request sent.');
        }

        $community->members()->syncWithoutDetaching([$user->id => ['role' => 'user']]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'joined',
                'is_member' => true,
                'is_pending' => false,
                'members_count' => $community->members()->count(),
            ]);
        }

        return back();
    }

    public function leave(Request $request, Community $community)
    {
        $user = $request->user();

        abort_if($community->isCreator($user), 403, 'The community creator cannot leave.');

        $community->detachUserRoles($user->id);
        $community->members()->detach($user->id);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'left',
                'is_member' => false,
                'is_pending' => false,
                'members_count' => $community->members()->count(),
            ]);
        }

        return back();
    }

    public function destroy(Request $request, Community $community, NotificationService $notifications)
    {
        $user = $request->user();
        abort_unless($community->isCreator($user), 403);

        $request->validateWithBag('communityDeletion', [
            'confirm_name' => ['required', 'string', Rule::in([$community->name])],
        ], [
            'confirm_name.in' => "Please type {$community->name} exactly to confirm deletion.",
        ]);

        $community->forceFill(['deleted_by_id' => $user->id])->save();
        $community->delete();

        $notifications->communityScheduledForDeletion($community, $user, byStaff: false);

        return redirect()
            ->route('communities.index')
            ->with('status', "t/{$community->name} has been scheduled for deletion. You can restore it within ".Community::SOFT_DELETE_GRACE_DAYS.' days before permanent removal.');
    }

    public function restore(Request $request, Community $community, NotificationService $notifications)
    {
        abort_unless($community->trashed(), 404);

        $user = $request->user();
        abort_unless($community->canBeRestoredBy($user), 403);

        $community->forceFill(['deleted_by_id' => null])->save();
        $community->restore();

        $notifications->communityRestored($community, $user, byStaff: false);

        return redirect()
            ->route('communities.show', $community)
            ->with('status', "t/{$community->name} has been restored.");
    }
}
