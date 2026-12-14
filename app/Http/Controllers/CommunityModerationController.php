<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\CommunityBan;
use App\Models\CommunityFlair;
use App\Models\CommunityJoinRequest;
use App\Models\CommunityLink;
use App\Models\CommunityRole;
use App\Models\CommunityRule;
use App\Models\Post;
use App\Models\User;
use App\Services\ContentModerationService;
use App\Services\DeveloperAuditService;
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
        $isDeveloper = $user->isDeveloper();
        $canKick = $community->hasPermission($user, 'kick_members');
        $canBan = $community->hasPermission($user, 'ban_members');
        $canManageRequests = $community->hasPermission($user, 'manage_join_requests');
        $canApprovePosts = $community->hasPermission($user, 'approve_posts');

        $allowedTabs = array_values(array_filter([
            $isAdmin ? 'settings' : null,
            $isAdmin ? 'roles' : null,
            $isAdmin ? 'rules' : null,
            $isAdmin ? 'links' : null,
            $isAdmin ? 'flairs' : null,
            ($isAdmin || $canKick || $canBan) ? 'members' : null,
            $canManageRequests ? 'requests' : null,
            $canApprovePosts ? 'queue' : null,
        ]));

        $requestedTab = (string) $request->query('tab', '');
        $activeTab = in_array($requestedTab, $allowedTabs, true)
            ? $requestedTab
            : ($allowedTabs[0] ?? 'members');

        $roles = $community->roles()->withCount('users')->get();
        $rules = $isAdmin ? $community->rules()->get() : collect();
        $links = $isAdmin ? $community->links()->get() : collect();
        $flairs = $isAdmin ? $community->flairs()->withCount('posts')->get() : collect();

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
            'isDeveloper',
            'canKick',
            'canBan',
            'canManageRequests',
            'canApprovePosts',
            'roles',
            'rules',
            'links',
            'flairs',
            'members',
            'badgesByUser',
            'activeBans',
            'joinRequests',
            'pendingPosts',
        ));
    }

    public function updateSettings(Request $request, Community $community, NotificationService $notifications, ProfileMediaService $media, DeveloperAuditService $audit, ContentModerationService $moderation)
    {
        $user = $request->user();
        $wasRegular = $community->isRegularAdmin($user);
        abort_unless($community->isAdmin($user), 403);

        $data = $request->validate([
            'description' => ['nullable', 'string', 'max:500'],
            'visibility' => ['required', 'in:public,private'],
            'require_post_approval' => ['nullable', 'boolean'],
            'chat_enabled' => ['nullable', 'boolean'],
            'require_post_flair' => ['nullable', 'boolean'],
            'allow_polls' => ['nullable', 'boolean'],
            'allow_tierlists' => ['nullable', 'boolean'],
            'allow_comment_images' => ['nullable', 'boolean'],
            'avatar' => ProfileMediaService::imageRules(),
            'banner' => ProfileMediaService::imageRules(),
            'remove_avatar' => ['nullable', 'boolean'],
            'remove_banner' => ['nullable', 'boolean'],
        ]);

        $moderation->assertAllowed(
            [$data['description'] ?? ''],
            array_values(array_filter([$request->file('avatar'), $request->file('banner')])),
            'description',
            [
                'user_id' => $user->id,
                'community_id' => $community->id,
                'content_type' => 'community',
            ]
        );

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
        $newChatEnabled = $request->has('chat_enabled')
            ? $request->boolean('chat_enabled')
            : (bool) $community->chat_enabled;
        $newRequireFlair = $request->has('require_post_flair')
            ? $request->boolean('require_post_flair')
            : (bool) $community->require_post_flair;
        $newAllowPolls = $request->has('allow_polls')
            ? $request->boolean('allow_polls')
            : (bool) $community->allow_polls;
        $newAllowTierlists = $request->has('allow_tierlists')
            ? $request->boolean('allow_tierlists')
            : (bool) $community->allow_tierlists;
        $newAllowCommentImages = $request->has('allow_comment_images')
            ? $request->boolean('allow_comment_images')
            : (bool) ($community->allow_comment_images ?? true);

        $autoApprovedPosts = collect();

        DB::transaction(function () use ($community, $data, $avatarPath, $bannerPath, $wasApprovalEnabled, $newApprovalEnabled, $newChatEnabled, $newRequireFlair, $newAllowPolls, $newAllowTierlists, $newAllowCommentImages, $user, &$autoApprovedPosts) {
            $community->update([
                'description' => $data['description'] ?? null,
                'visibility' => $data['visibility'],
                'require_post_approval' => $newApprovalEnabled,
                'chat_enabled' => $newChatEnabled,
                'require_post_flair' => $newRequireFlair,
                'allow_polls' => $newAllowPolls,
                'allow_tierlists' => $newAllowTierlists,
                'allow_comment_images' => $newAllowCommentImages,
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

        $audit->logIfSudo(
            $user,
            $community,
            $wasRegular,
            'sudo.community.settings_updated',
            'community',
            $community->id,
            "t/{$community->name}",
            [
                'visibility' => $community->visibility,
                'require_post_approval' => $community->require_post_approval,
            ]
        );

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'settings'])
            ->with('status', 'Community settings updated.');
    }

    public function updateMedia(Request $request, Community $community, ProfileMediaService $media, DeveloperAuditService $audit, ContentModerationService $moderation)
    {
        $user = $request->user();
        $wasRegular = $community->isRegularAdmin($user);
        abort_unless($community->isAdmin($user), 403);

        $request->validate([
            'avatar' => ProfileMediaService::imageRules(),
            'banner' => ProfileMediaService::imageRules(),
            'remove_avatar' => ['nullable', 'boolean'],
            'remove_banner' => ['nullable', 'boolean'],
        ]);

        $moderation->assertAllowed(
            [],
            array_values(array_filter([$request->file('avatar'), $request->file('banner')])),
            'avatar',
            [
                'user_id' => $user->id,
                'community_id' => $community->id,
                'content_type' => 'community',
            ]
        );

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

        $audit->logIfSudo($user, $community, $wasRegular, 'sudo.community.media_updated', 'community', $community->id, "t/{$community->name}");

        return back()->with('status', 'Community branding updated.');
    }

    public function storeRole(Request $request, Community $community, DeveloperAuditService $audit)
    {
        $actor = $request->user();
        $wasRegular = $community->isRegularAdmin($actor);
        abort_unless($community->isAdmin($actor), 403);

        $data = $this->validateRole($request, $community);

        $role = $community->roles()->create($data);

        $audit->logIfSudo($actor, $community, $wasRegular, 'sudo.role.created', 'community_role', $role->id, $role->name);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'roles'])
            ->with('status', 'Role created.');
    }

    public function updateRole(Request $request, Community $community, CommunityRole $role, DeveloperAuditService $audit)
    {
        $actor = $request->user();
        $wasRegular = $community->isRegularAdmin($actor);
        abort_unless($community->isAdmin($actor), 403);
        abort_unless($role->community_id === $community->id, 404);

        $data = $this->validateRole($request, $community, $role);

        $role->update($data);

        $audit->logIfSudo($actor, $community, $wasRegular, 'sudo.role.updated', 'community_role', $role->id, $role->name);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'roles'])
            ->with('status', 'Role updated.');
    }

    public function destroyRole(Request $request, Community $community, CommunityRole $role, DeveloperAuditService $audit)
    {
        $actor = $request->user();
        $wasRegular = $community->isRegularAdmin($actor);
        abort_unless($community->isAdmin($actor), 403);
        abort_unless($role->community_id === $community->id, 404);

        $roleId = $role->id;
        $roleName = $role->name;
        $role->delete();

        $audit->logIfSudo($actor, $community, $wasRegular, 'sudo.role.deleted', 'community_role', $roleId, $roleName);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'roles'])
            ->with('status', 'Role deleted.');
    }

    public function syncMemberRoles(Request $request, Community $community, User $user, NotificationService $notifications, DeveloperAuditService $audit)
    {
        $actor = $request->user();
        $wasRegular = $community->isRegularAdmin($actor);
        abort_unless($community->isAdmin($actor), 403);
        abort_unless($community->isMember($user), 404);

        if ($user->isDeveloper() && ! $actor->isDeveloper()) {
            abort(403, 'Cannot modify roles of a Developer.');
        }

        if ($user->isDeveloper() && $actor->id !== $user->id) {
            abort(403, 'Cannot modify roles of another Developer.');
        }

        $data = $request->validate([
            'is_admin' => ['nullable', 'boolean'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer'],
        ]);

        $makeAdmin = (bool) ($data['is_admin'] ?? false);

        if ($community->isCreator($user) && ! $makeAdmin && ! $actor->isDeveloper()) {
            abort(403, 'The community creator cannot be demoted.');
        }

        if ($community->isRegularAdmin($user) && ! $makeAdmin && ! $community->isCreator($actor) && ! $actor->isDeveloper()) {
            abort(403, 'Only the community creator can demote another Admin.');
        }

        $wasAdmin = $community->isRegularAdmin($user);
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

            $audit->logIfSudo(
                $actor,
                $community,
                $wasRegular,
                'sudo.member.roles_synced',
                'user',
                $user->id,
                "{$user->name} (u/{$user->username})",
                ['is_admin' => $makeAdmin, 'roles' => $roleNames]
            );
        }

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'members'])
            ->with('status', "Updated roles for {$user->name}.");
    }

    public function kick(Request $request, Community $community, User $user, NotificationService $notifications, DeveloperAuditService $audit)
    {
        $actor = $request->user();
        $wasRegular = $community->hasRegularPermission($actor, 'kick_members');
        abort_unless($community->hasPermission($actor, 'kick_members'), 403);
        abort_unless($community->isMember($user), 404);
        abort_unless($community->canModerateMember($actor, $user), 403);

        DB::transaction(function () use ($community, $user) {
            $community->detachUserRoles($user->id);
            $community->members()->detach($user->id);
            $community->joinRequests()->where('user_id', $user->id)->delete();
        });

        $notifications->memberKicked($community, $user);
        $audit->logIfSudo($actor, $community, $wasRegular, 'sudo.member.kicked', 'user', $user->id, "{$user->name} (u/{$user->username})");

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'members'])
            ->with('status', "{$user->name} was kicked from the community.");
    }

    public function ban(Request $request, Community $community, User $user, NotificationService $notifications, DeveloperAuditService $audit)
    {
        $actor = $request->user();
        $wasRegular = $community->hasRegularPermission($actor, 'ban_members');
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
        $audit->logIfSudo(
            $actor,
            $community,
            $wasRegular,
            'sudo.member.banned',
            'user',
            $user->id,
            "{$user->name} (u/{$user->username})",
            ['duration' => $data['duration'], 'reason' => $data['reason'] ?? null]
        );

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'members'])
            ->with('status', "{$user->name} was banned.");
    }

    public function unban(Request $request, Community $community, User $user, NotificationService $notifications, DeveloperAuditService $audit)
    {
        $actor = $request->user();
        $wasRegular = $community->hasRegularPermission($actor, 'ban_members');
        abort_unless($community->hasPermission($actor, 'ban_members'), 403);

        $deleted = $community->bans()->where('user_id', $user->id)->delete();

        if ($deleted > 0) {
            $notifications->memberUnbanned($community, $user);
            $audit->logIfSudo($actor, $community, $wasRegular, 'sudo.member.unbanned', 'user', $user->id, "{$user->name} (u/{$user->username})");
        }

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'members'])
            ->with('status', "{$user->name} was unbanned.");
    }

    public function approveJoinRequest(Request $request, Community $community, CommunityJoinRequest $joinRequest, NotificationService $notifications, DeveloperAuditService $audit)
    {
        $actor = $request->user();
        $wasRegular = $community->hasRegularPermission($actor, 'manage_join_requests');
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
        $audit->logIfSudo(
            $actor,
            $community,
            $wasRegular,
            'sudo.join_request.approved',
            'user',
            $joinRequest->user_id,
            "{$joinRequest->user->name} (u/{$joinRequest->user->username})"
        );

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'requests'])
            ->with('status', 'Join request approved.');
    }

    public function rejectJoinRequest(Request $request, Community $community, CommunityJoinRequest $joinRequest, NotificationService $notifications, DeveloperAuditService $audit)
    {
        $actor = $request->user();
        $wasRegular = $community->hasRegularPermission($actor, 'manage_join_requests');
        abort_unless($community->hasPermission($actor, 'manage_join_requests'), 403);
        abort_unless($joinRequest->community_id === $community->id, 404);

        $joinRequest->update([
            'status' => 'rejected',
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ]);

        $notifications->joinRequestRejected($community, $joinRequest->user);
        $audit->logIfSudo(
            $actor,
            $community,
            $wasRegular,
            'sudo.join_request.rejected',
            'user',
            $joinRequest->user_id,
            "{$joinRequest->user->name} (u/{$joinRequest->user->username})"
        );

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'requests'])
            ->with('status', 'Join request rejected.');
    }

    public function approvePost(Request $request, Community $community, Post $post, NotificationService $notifications, DeveloperAuditService $audit)
    {
        $actor = $request->user();
        $wasRegular = $community->hasRegularPermission($actor, 'approve_posts');
        abort_unless($community->hasPermission($actor, 'approve_posts'), 403);
        abort_unless($post->community_id === $community->id, 404);

        $post->update([
            'status' => 'approved',
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        $notifications->postApproved($post, $actor);
        $audit->logIfSudo($actor, $community, $wasRegular, 'sudo.post.approved', 'post', $post->id, $post->title);

        return back()->with('status', 'Post approved and published.');
    }

    public function rejectPost(Request $request, Community $community, Post $post, NotificationService $notifications, DeveloperAuditService $audit)
    {
        $actor = $request->user();
        $wasRegular = $community->hasRegularPermission($actor, 'approve_posts');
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
        $audit->logIfSudo(
            $actor,
            $community,
            $wasRegular,
            'sudo.post.rejected',
            'post',
            $post->id,
            $post->title,
            ['reason' => $data['rejection_reason'] ?? null]
        );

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

    public function storeRule(Request $request, Community $community, ContentModerationService $moderation)
    {
        $user = $request->user();
        abort_unless($community->isAdmin($user), 403);

        if ($community->rules()->count() >= CommunityRule::MAX_PER_COMMUNITY) {
            return redirect()
                ->route('communities.manage', [$community, 'tab' => 'rules'])
                ->withErrors(['title' => 'Maximum of '.CommunityRule::MAX_PER_COMMUNITY.' rules per community reached.']);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $moderation->assertAllowed(
            [$data['title'], $data['description'] ?? ''],
            [],
            'title',
            ['user_id' => $user->id, 'community_id' => $community->id, 'content_type' => 'community']
        );

        $nextPos = ((int) $community->rules()->max('position')) + 1;

        $community->rules()->create([
            'title' => trim($data['title']),
            'description' => isset($data['description']) && trim($data['description']) !== '' ? trim($data['description']) : null,
            'position' => $nextPos,
        ]);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'rules'])
            ->with('status', 'Rule added.');
    }

    public function updateRule(Request $request, Community $community, CommunityRule $rule, ContentModerationService $moderation)
    {
        $user = $request->user();
        abort_unless($community->isAdmin($user), 403);
        abort_unless($rule->community_id === $community->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $moderation->assertAllowed(
            [$data['title'], $data['description'] ?? ''],
            [],
            'title',
            ['user_id' => $user->id, 'community_id' => $community->id, 'content_type' => 'community']
        );

        $rule->update([
            'title' => trim($data['title']),
            'description' => isset($data['description']) && trim($data['description']) !== '' ? trim($data['description']) : null,
        ]);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'rules'])
            ->with('status', 'Rule updated.');
    }

    public function destroyRule(Request $request, Community $community, CommunityRule $rule)
    {
        abort_unless($community->isAdmin($request->user()), 403);
        abort_unless($rule->community_id === $community->id, 404);

        DB::transaction(function () use ($community, $rule): void {
            $rule->delete();
            $community->rules()->get()->values()->each(function (CommunityRule $item, int $idx): void {
                $item->forceFill(['position' => $idx + 1])->save();
            });
        });

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'rules'])
            ->with('status', 'Rule removed.');
    }

    public function moveRule(Request $request, Community $community, CommunityRule $rule)
    {
        abort_unless($community->isAdmin($request->user()), 403);
        abort_unless($rule->community_id === $community->id, 404);

        $data = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        DB::transaction(function () use ($community, $rule, $data): void {
            $ordered = $community->rules()->get()->values();
            $idx = $ordered->search(fn (CommunityRule $r) => $r->id === $rule->id);
            if ($idx === false) {
                return;
            }
            $swapIdx = $data['direction'] === 'up' ? $idx - 1 : $idx + 1;
            if (! isset($ordered[$swapIdx])) {
                return;
            }
            $other = $ordered[$swapIdx];
            $ordered[$idx] = $other;
            $ordered[$swapIdx] = $rule;

            $ordered->each(function (CommunityRule $item, int $pos): void {
                $item->forceFill(['position' => $pos + 1])->save();
            });
        });

        return redirect()->route('communities.manage', [$community, 'tab' => 'rules']);
    }

    public function storeLink(Request $request, Community $community, ContentModerationService $moderation)
    {
        $user = $request->user();
        abort_unless($community->isAdmin($user), 403);

        if ($community->links()->count() >= CommunityLink::MAX_PER_COMMUNITY) {
            return redirect()
                ->route('communities.manage', [$community, 'tab' => 'links'])
                ->withErrors(['label' => 'Maximum of '.CommunityLink::MAX_PER_COMMUNITY.' hyperlink buttons per community reached.']);
        }

        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'url' => ['required', 'url:http,https', 'max:500', 'regex:/^https?:\/\//i'],
            'style' => ['required', Rule::in(array_keys(CommunityLink::STYLES))],
        ]);

        $moderation->assertAllowed(
            [$data['label']],
            [],
            'label',
            ['user_id' => $user->id, 'community_id' => $community->id, 'content_type' => 'community']
        );

        $nextPos = ((int) $community->links()->max('position')) + 1;

        $community->links()->create([
            'label' => trim($data['label']),
            'url' => trim($data['url']),
            'style' => $data['style'],
            'position' => $nextPos,
        ]);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'links'])
            ->with('status', 'Hyperlink button added.');
    }

    public function updateLink(Request $request, Community $community, CommunityLink $link, ContentModerationService $moderation)
    {
        $user = $request->user();
        abort_unless($community->isAdmin($user), 403);
        abort_unless($link->community_id === $community->id, 404);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'url' => ['required', 'url:http,https', 'max:500', 'regex:/^https?:\/\//i'],
            'style' => ['required', Rule::in(array_keys(CommunityLink::STYLES))],
        ]);

        $moderation->assertAllowed(
            [$data['label']],
            [],
            'label',
            ['user_id' => $user->id, 'community_id' => $community->id, 'content_type' => 'community']
        );

        $link->update([
            'label' => trim($data['label']),
            'url' => trim($data['url']),
            'style' => $data['style'],
        ]);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'links'])
            ->with('status', 'Hyperlink button updated.');
    }

    public function destroyLink(Request $request, Community $community, CommunityLink $link)
    {
        abort_unless($community->isAdmin($request->user()), 403);
        abort_unless($link->community_id === $community->id, 404);

        DB::transaction(function () use ($community, $link): void {
            $link->delete();
            $community->links()->get()->values()->each(function (CommunityLink $item, int $idx): void {
                $item->forceFill(['position' => $idx + 1])->save();
            });
        });

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'links'])
            ->with('status', 'Hyperlink button removed.');
    }

    public function moveLink(Request $request, Community $community, CommunityLink $link)
    {
        abort_unless($community->isAdmin($request->user()), 403);
        abort_unless($link->community_id === $community->id, 404);

        $data = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        DB::transaction(function () use ($community, $link, $data): void {
            $ordered = $community->links()->get()->values();
            $idx = $ordered->search(fn (CommunityLink $l) => $l->id === $link->id);
            if ($idx === false) {
                return;
            }
            $swapIdx = $data['direction'] === 'up' ? $idx - 1 : $idx + 1;
            if (! isset($ordered[$swapIdx])) {
                return;
            }
            $other = $ordered[$swapIdx];
            $ordered[$idx] = $other;
            $ordered[$swapIdx] = $link;

            $ordered->each(function (CommunityLink $item, int $pos): void {
                $item->forceFill(['position' => $pos + 1])->save();
            });
        });

        return redirect()->route('communities.manage', [$community, 'tab' => 'links']);
    }

    public function storeFlair(Request $request, Community $community, ContentModerationService $moderation)
    {
        $user = $request->user();
        abort_unless($community->isAdmin($user), 403);

        if ($community->flairs()->count() >= CommunityFlair::MAX_PER_COMMUNITY) {
            return redirect()
                ->route('communities.manage', [$community, 'tab' => 'flairs'])
                ->withErrors(['name' => 'Maximum of '.CommunityFlair::MAX_PER_COMMUNITY.' flairs per community reached.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'color' => ['required', Rule::in(array_keys(CommunityRole::COLORS))],
            'is_mod_only' => ['nullable', 'boolean'],
        ]);

        $name = trim($data['name']);
        $duplicate = $community->flairs()->whereRaw('LOWER(name) = ?', [strtolower($name)])->exists();
        if ($duplicate) {
            return redirect()
                ->route('communities.manage', [$community, 'tab' => 'flairs'])
                ->withErrors(['name' => 'A flair with this name already exists in this community.'])
                ->withInput();
        }

        $moderation->assertAllowed(
            [$name],
            [],
            'name',
            ['user_id' => $user->id, 'community_id' => $community->id, 'content_type' => 'community']
        );

        $nextPos = ((int) $community->flairs()->max('position')) + 1;

        $community->flairs()->create([
            'name' => $name,
            'color' => $data['color'],
            'is_mod_only' => $request->boolean('is_mod_only'),
            'position' => $nextPos,
        ]);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'flairs'])
            ->with('status', 'Post flair created.');
    }

    public function updateFlair(Request $request, Community $community, CommunityFlair $flair, ContentModerationService $moderation)
    {
        $user = $request->user();
        abort_unless($community->isAdmin($user), 403);
        abort_unless($flair->community_id === $community->id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'color' => ['required', Rule::in(array_keys(CommunityRole::COLORS))],
            'is_mod_only' => ['nullable', 'boolean'],
        ]);

        $name = trim($data['name']);
        $duplicate = $community->flairs()
            ->where('id', '!=', $flair->id)
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->exists();

        if ($duplicate) {
            return redirect()
                ->route('communities.manage', [$community, 'tab' => 'flairs'])
                ->withErrors(['name' => 'A flair with this name already exists in this community.'])
                ->withInput();
        }

        $moderation->assertAllowed(
            [$name],
            [],
            'name',
            ['user_id' => $user->id, 'community_id' => $community->id, 'content_type' => 'community']
        );

        $flair->update([
            'name' => $name,
            'color' => $data['color'],
            'is_mod_only' => $request->boolean('is_mod_only'),
        ]);

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'flairs'])
            ->with('status', 'Post flair updated.');
    }

    public function destroyFlair(Request $request, Community $community, CommunityFlair $flair)
    {
        abort_unless($community->isAdmin($request->user()), 403);
        abort_unless($flair->community_id === $community->id, 404);

        $flair->delete();

        return redirect()
            ->route('communities.manage', [$community, 'tab' => 'flairs'])
            ->with('status', 'Post flair deleted.');
    }
}
