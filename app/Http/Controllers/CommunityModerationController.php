<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\CommunityBan;
use App\Models\CommunityJoinRequest;
use App\Models\CommunityRole;
use App\Models\Post;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\ProfileMediaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CommunityModerationController extends Controller
{
    public function index(Request $request, Community $community)
    {
        $user = $request->user();
        abort_unless($community->hasAnyModPermission($user), 403);

        $isAdmin = $community->isAdmin($user);
        $isCreator = $community->isCreator($user);
        $canKick = $community->hasPermission($user, 'kick_members');
        $canBan = $community->hasPermission($user, 'ban_members');
        $canManageRequests = $community->hasPermission($user, 'manage_join_requests');
        $canApprovePosts = $community->hasPermission($user, 'approve_posts');

        $allowedTabs = array_values(array_filter([
            $isAdmin ? 'settings' : null,
            $isAdmin ? 'roles' : null,
            ($isAdmin || $canKick || $canBan) ? 'members' : null,
            $canManageRequests ? 'requests' : null,
            $canApprovePosts ? 'queue' : null,
        ]));

        $requestedTab = (string) $request->query('tab', '');
        $activeTab = in_array($requestedTab, $allowedTabs, true)
            ? $requestedTab
            : ($allowedTabs[0] ?? 'members');

        $roles = $community->roles()->withCount('users')->get();

        $members = ($isAdmin || $canKick || $canBan)
            ? $community->members()->orderBy('name')->get()
            : collect();

        $badgesByUser = $members->isNotEmpty()
            ? $community->roleBadgesForUsers($members->pluck('id')->all())
            : [];

        $activeBans = ($isAdmin || $canBan)
            ? $community->activeBans()->with(['user', 'bannedBy'])->latest()->get()
            : collect();

        $joinRequests = $canManageRequests
            ? $community->joinRequests()->pending()->with('user')->latest()->get()
            : collect();

        $pendingPosts = $canApprovePosts
            ? $community->posts()->pending()->with(['user', 'images'])->latest()->get()
            : collect();

        return view('communities.manage', compact(
            'community',
            'allowedTabs',
            'activeTab',
            'isAdmin',
            'isCreator',
            'canKick',
            'canBan',
            'canManageRequests',
            'canApprovePosts',
            'roles',
            'members',
            'badgesByUser',
            'activeBans',
            'joinRequests',
            'pendingPosts',
        ));
    }

    public function updateSettings(Request $request, Community $community, NotificationService $notifications, ProfileMediaService $media)
    {
        $user = $request->user();
        abort_unless($community->isAdmin($user), 403);

        $data = $request->validate([
            'description' => ['nullable', 'string', 'max:500'],
            'visibility' => ['required', 'in:public,private'],
            'require_post_approval' => ['nullable', 'boolean'],
            'avatar' => ProfileMediaService::imageRules(),
            'banner' => ProfileMediaService::imageRules(),
            'remove_avatar' => ['nullable', 'boolean'],
            'remove_banner' => ['nullable', 'boolean'],
        ]);

        $avatarPath = $community->avatar;
        $bannerPath = $community->banner;

        if ($request->boolean('remove_avatar') && ! $request->hasFile('avatar')) {
            $media->delete($avatarPath);
            $avatarPath = null;
        } elseif ($request->hasFile('avatar')) {
            $avatarPath = $media->storeAvatar(
                $request->file('avatar'),
                "communities/{$community->id}",
                $avatarPath,
                'avatar',
            );
        }

        if ($request->boolean('remove_banner') && ! $request->hasFile('banner')) {
            $media->delete($bannerPath);
            $bannerPath = null;
        } elseif ($request->hasFile('banner')) {
            $bannerPath = $media->storeBanner(
                $request->file('banner'),
                "communities/{$community->id}",
                $bannerPath,
                'banner',
            );
        }

        $wasApprovalEnabled = (bool) $community->require_post_approval;
        $newApprovalEnabled = (bool) ($data['require_post_approval'] ?? false);

        $autoApprovedPosts = collect();

        DB::transaction(function () use ($community, $data, $avatarPath, $bannerPath, $wasApprovalEnabled, $newApprovalEnabled, $user, &$autoApprovedPosts) {
            $community->update([
                'description' => $data['description'] ?? null,
                'visibility' => $data['visibility'],
                'require_post_approval' => $newApprovalEnabled,
                'avatar' => $avatarPath,
                'banner' => $bannerPath,
            ]);

            if ($wasApprovalEnabled && ! $newApprovalEnabled) {
                $autoApprovedPosts = $community->posts()
                    ->where('status', 'pending')
                    ->with(['user', 'community'])
                    ->get();

                if ($autoApprovedPosts->isNotEmpty()) {
                    $community->posts()
                        ->whereIn('id', $autoApprovedPosts->pluck('id'))
                        ->update([
                            'status' => 'approved',
                            'reviewed_by' => $user->id,
                            'reviewed_at' => now(),
                            'rejection_reason' => null,
                        ]);
                }
            }
        });

        foreach ($autoApprovedPosts as $approvedPost) {
            $notifications->postApproved($approvedPost, $user);
        }

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'settings'])
            ->with('status', 'Community settings updated.');
    }

    public function updateMedia(Request $request, Community $community, ProfileMediaService $media)
    {
        $user = $request->user();
        abort_unless($community->isAdmin($user), 403);

        $request->validate([
            'avatar' => ProfileMediaService::imageRules(),
            'banner' => ProfileMediaService::imageRules(),
            'remove_avatar' => ['nullable', 'boolean'],
            'remove_banner' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('remove_avatar') && ! $request->hasFile('avatar')) {
            $media->delete($community->avatar);
            $community->avatar = null;
        } elseif ($request->hasFile('avatar')) {
            $community->avatar = $media->storeAvatar(
                $request->file('avatar'),
                "communities/{$community->id}",
                $community->avatar,
                'avatar',
            );
        }

        if ($request->boolean('remove_banner') && ! $request->hasFile('banner')) {
            $media->delete($community->banner);
            $community->banner = null;
        } elseif ($request->hasFile('banner')) {
            $community->banner = $media->storeBanner(
                $request->file('banner'),
                "communities/{$community->id}",
                $community->banner,
                'banner',
            );
        }

        $community->save();

        return back()->with('status', 'Community branding updated.');
    }

    public function storeRole(Request $request, Community $community)
    {
        abort_unless($community->isAdmin($request->user()), 403);

        $data = $this->validateRole($request, $community);

        $community->roles()->create($data);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'roles'])
            ->with('status', 'Role created.');
    }

    public function updateRole(Request $request, Community $community, CommunityRole $role)
    {
        abort_unless($community->isAdmin($request->user()), 403);
        abort_unless($role->community_id === $community->id, 404);

        $data = $this->validateRole($request, $community, $role);

        $role->update($data);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'roles'])
            ->with('status', 'Role updated.');
    }

    public function destroyRole(Request $request, Community $community, CommunityRole $role)
    {
        abort_unless($community->isAdmin($request->user()), 403);
        abort_unless($role->community_id === $community->id, 404);

        $role->delete();

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'roles'])
            ->with('status', 'Role deleted.');
    }

    public function syncMemberRoles(Request $request, Community $community, User $user, NotificationService $notifications)
    {
        $actor = $request->user();
        abort_unless($community->isAdmin($actor), 403);
        abort_unless($community->isMember($user), 404);

        $data = $request->validate([
            'is_admin' => ['nullable', 'boolean'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer'],
        ]);

        $makeAdmin = (bool) ($data['is_admin'] ?? false);

        if ($community->isCreator($user) && ! $makeAdmin) {
            abort(403, 'The community creator cannot be demoted.');
        }

        if ($community->isAdmin($user) && ! $makeAdmin && ! $community->isCreator($actor)) {
            abort(403, 'Only the community creator can demote another Admin.');
        }

        $wasAdmin = $community->isAdmin($user);
        $oldRoleIds = DB::table('community_role_user')
            ->join('community_roles', 'community_roles.id', '=', 'community_role_user.community_role_id')
            ->where('community_roles.community_id', $community->id)
            ->where('community_role_user.user_id', $user->id)
            ->pluck('community_roles.id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        $allowedRoles = $community->roles()->get(['id', 'name']);
        $allowedRoleIds = $allowedRoles->pluck('id')->all();
        $requestedIds = array_map('intval', $data['role_ids'] ?? []);
        $syncIds = array_values(array_unique(array_intersect($requestedIds, $allowedRoleIds)));
        sort($syncIds);

        DB::transaction(function () use ($community, $user, $makeAdmin, $syncIds) {
            $community->members()->updateExistingPivot($user->id, [
                'role' => $makeAdmin ? 'admin' : 'user',
            ]);

            $community->detachUserRoles($user->id);

            if ($syncIds !== []) {
                $user->communityRoles()->attach($syncIds);
            }
        });

        if ($wasAdmin !== $makeAdmin || $oldRoleIds !== $syncIds) {
            $roleNames = $allowedRoles
                ->whereIn('id', $syncIds)
                ->pluck('name')
                ->values()
                ->all();

            $notifications->rolesUpdated($community, $user, $makeAdmin, $roleNames, $actor);
        }

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'members'])
            ->with('status', "Updated roles for {$user->name}.");
    }

    public function kick(Request $request, Community $community, User $user, NotificationService $notifications)
    {
        $actor = $request->user();
        abort_unless($community->hasPermission($actor, 'kick_members'), 403);
        abort_unless($community->isMember($user), 404);
        abort_unless($community->canModerateMember($actor, $user), 403);

        DB::transaction(function () use ($community, $user) {
            $community->detachUserRoles($user->id);
            $community->members()->detach($user->id);
            $community->joinRequests()->where('user_id', $user->id)->delete();
        });

        $notifications->memberKicked($community, $user);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'members'])
            ->with('status', "{$user->name} was kicked from the community.");
    }

    public function ban(Request $request, Community $community, User $user, NotificationService $notifications)
    {
        $actor = $request->user();
        abort_unless($community->hasPermission($actor, 'ban_members'), 403);
        abort_unless($community->canModerateMember($actor, $user), 403);

        $data = $request->validate([
            'duration' => ['required', 'in:1d,7d,30d,permanent,custom'],
            'expires_at' => ['nullable', 'date', 'after:now', 'required_if:duration,custom'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $expiresAt = match ($data['duration']) {
            '1d' => now()->addDay(),
            '7d' => now()->addDays(7),
            '30d' => now()->addDays(30),
            'custom' => Carbon::parse($data['expires_at']),
            default => null,
        };

        DB::transaction(function () use ($community, $user, $actor, $data, $expiresAt) {
            $community->detachUserRoles($user->id);
            $community->members()->detach($user->id);
            $community->joinRequests()->where('user_id', $user->id)->delete();

            CommunityBan::updateOrCreate(
                ['community_id' => $community->id, 'user_id' => $user->id],
                [
                    'banned_by' => $actor->id,
                    'reason' => $data['reason'] ?? null,
                    'expires_at' => $expiresAt,
                ]
            );
        });

        $notifications->memberBanned($community, $user, $data['reason'] ?? null, $expiresAt);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'members'])
            ->with('status', "{$user->name} was banned.");
    }

    public function unban(Request $request, Community $community, User $user, NotificationService $notifications)
    {
        $actor = $request->user();
        abort_unless($community->hasPermission($actor, 'ban_members'), 403);

        $deleted = $community->bans()->where('user_id', $user->id)->delete();

        if ($deleted > 0) {
            $notifications->memberUnbanned($community, $user);
        }

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'members'])
            ->with('status', "{$user->name} was unbanned.");
    }

    public function approveJoinRequest(Request $request, Community $community, CommunityJoinRequest $joinRequest, NotificationService $notifications)
    {
        $actor = $request->user();
        abort_unless($community->hasPermission($actor, 'manage_join_requests'), 403);
        abort_unless($joinRequest->community_id === $community->id, 404);
        abort_if($community->isBanned($joinRequest->user), 403, 'User is banned.');

        DB::transaction(function () use ($community, $joinRequest, $actor) {
            $joinRequest->update([
                'status' => 'approved',
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ]);

            $community->members()->syncWithoutDetaching([
                $joinRequest->user_id => ['role' => 'user'],
            ]);
        });

        $notifications->joinRequestApproved($community, $joinRequest->user);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'requests'])
            ->with('status', 'Join request approved.');
    }

    public function rejectJoinRequest(Request $request, Community $community, CommunityJoinRequest $joinRequest, NotificationService $notifications)
    {
        $actor = $request->user();
        abort_unless($community->hasPermission($actor, 'manage_join_requests'), 403);
        abort_unless($joinRequest->community_id === $community->id, 404);

        $joinRequest->update([
            'status' => 'rejected',
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ]);

        $notifications->joinRequestRejected($community, $joinRequest->user);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'requests'])
            ->with('status', 'Join request rejected.');
    }

    public function approvePost(Request $request, Community $community, Post $post, NotificationService $notifications)
    {
        $actor = $request->user();
        abort_unless($community->hasPermission($actor, 'approve_posts'), 403);
        abort_unless($post->community_id === $community->id, 404);

        $post->update([
            'status' => 'approved',
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        $notifications->postApproved($post, $actor);

        return back()->with('status', 'Post approved and published.');
    }

    public function rejectPost(Request $request, Community $community, Post $post, NotificationService $notifications)
    {
        $actor = $request->user();
        abort_unless($community->hasPermission($actor, 'approve_posts'), 403);
        abort_unless($post->community_id === $community->id, 404);

        $data = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $post->update([
            'status' => 'rejected',
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'rejection_reason' => $data['rejection_reason'] ?? null,
        ]);

        $notifications->postRejected($post, $data['rejection_reason'] ?? null, $actor);

        return back()->with('status', 'Post rejected.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRole(Request $request, Community $community, ?CommunityRole $ignoreRole = null): array
    {
        $uniqueNameRule = Rule::unique('community_roles', 'name')
            ->where('community_id', $community->id);

        if ($ignoreRole !== null) {
            $uniqueNameRule->ignore($ignoreRole->id);
        }

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:50', $uniqueNameRule],
            'color' => ['required', Rule::in(array_keys(CommunityRole::COLORS))],
        ];

        foreach (CommunityRole::PERMISSIONS as $perm) {
            $rules[$perm] = ['nullable', 'boolean'];
        }

        $validated = $request->validate($rules);

        $result = [
            'name' => $validated['name'],
            'color' => $validated['color'],
        ];

        foreach (CommunityRole::PERMISSIONS as $perm) {
            $result[$perm] = (bool) ($validated[$perm] ?? false);
        }

        return $result;
    }
}
