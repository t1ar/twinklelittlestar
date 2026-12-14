<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Community extends Model
{
    use SoftDeletes;

    public const NAME_REGEX = '/^[A-Za-z0-9][A-Za-z0-9_]*$/';

    public const SOFT_DELETE_GRACE_DAYS = 30;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'avatar',
        'banner',
        'creator_id',
        'visibility',
        'require_post_approval',
        'chat_enabled',
        'require_post_flair',
        'allow_polls',
        'allow_tierlists',
        'allow_comment_images',
        'deleted_by_id',
    ];

    protected $casts = [
        'require_post_approval' => 'boolean',
        'chat_enabled' => 'boolean',
        'require_post_flair' => 'boolean',
        'allow_polls' => 'boolean',
        'allow_tierlists' => 'boolean',
        'allow_comment_images' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Community $community): void {
            if (! $community->isForceDeleting()) {
                return;
            }

            $communityPaths = array_values(array_filter([$community->avatar, $community->banner]));
            $postIdsQuery = $community->posts()->select('id');
            $postImagePaths = PostImage::whereIn('post_id', $postIdsQuery)
                ->get(['path', 'thumb_path'])
                ->flatMap(fn (PostImage $image) => [$image->path, $image->thumb_path])
                ->all();

            $tierListImagePaths = TierListItem::whereHas('tierList', fn ($q) => $q->whereIn('post_id', $postIdsQuery))
                ->whereNotNull('image_path')
                ->pluck('image_path')
                ->all();

            $commentImagePaths = Comment::whereIn('post_id', $postIdsQuery)
                ->whereNotNull('image_path')
                ->get(['image_path', 'image_thumb_path'])
                ->flatMap(fn (Comment $comment) => [$comment->image_path, $comment->image_thumb_path])
                ->all();

            $paths = array_values(array_unique(array_filter(array_merge($communityPaths, $postImagePaths, $tierListImagePaths, $commentImagePaths))));
            if ($paths !== []) {
                Storage::disk(config('images.disk', 'public'))->delete($paths);
            }

            $commentIdsQuery = Comment::whereIn('post_id', $postIdsQuery)->select('id');
            Vote::where('votable_type', Comment::class)->whereIn('votable_id', $commentIdsQuery)->delete();
            Vote::where('votable_type', Post::class)->whereIn('votable_id', $postIdsQuery)->delete();
        });
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return ! empty($this->avatar)
            ? Storage::disk(config('images.disk', 'public'))->url($this->avatar)
            : null;
    }

    public function getBannerUrlAttribute(): ?string
    {
        return ! empty($this->banner)
            ? Storage::disk(config('images.disk', 'public'))->url($this->banner)
            : null;
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by_id');
    }

    public function members()
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function roles()
    {
        return $this->hasMany(CommunityRole::class)->orderBy('name');
    }

    public function bans()
    {
        return $this->hasMany(CommunityBan::class);
    }

    public function activeBans()
    {
        return $this->hasMany(CommunityBan::class)->active();
    }

    public function joinRequests()
    {
        return $this->hasMany(CommunityJoinRequest::class);
    }

    public function chatConversation()
    {
        return $this->hasOne(Conversation::class)->where('type', Conversation::TYPE_COMMUNITY);
    }

    public function rules()
    {
        return $this->hasMany(CommunityRule::class)->orderBy('position')->orderBy('id');
    }

    public function links()
    {
        return $this->hasMany(CommunityLink::class)->orderBy('position')->orderBy('id');
    }

    public function flairs()
    {
        return $this->hasMany(CommunityFlair::class)->orderBy('position')->orderBy('id');
    }

    public function usableFlairsFor(?User $user)
    {
        $query = $this->flairs();

        if (! $this->hasAnyModPermission($user)) {
            $query->where('is_mod_only', false);
        }

        return $query->get();
    }

    /**
     * Structured staff hierarchy: Owner -> Admins -> Moderators (members with >= 1 mod permission).
     *
     * @return array{owner: ?User, admins: \Illuminate\Support\Collection<int, User>, moderators: \Illuminate\Support\Collection<int, array{user: User, roles: \Illuminate\Support\Collection<int, CommunityRole>}>}
     */
    public function staffHierarchy(): array
    {
        $bannedIds = $this->activeBans()->pluck('user_id')->all();

        $owner = $this->creator()->first(['id', 'name', 'username', 'avatar', 'is_developer']);
        if ($owner !== null && in_array($owner->id, $bannedIds, true)) {
            $owner = null;
        }

        $admins = $this->members()
            ->wherePivot('role', 'admin')
            ->where('users.id', '!=', $this->creator_id)
            ->when($bannedIds !== [], fn ($q) => $q->whereNotIn('users.id', $bannedIds))
            ->orderBy('users.name')
            ->get(['users.id', 'users.name', 'users.username', 'users.avatar', 'users.is_developer']);

        $excludeModIds = collect([$this->creator_id])
            ->merge($admins->pluck('id'))
            ->merge($bannedIds)
            ->unique()
            ->values()
            ->all();

        $modRoles = $this->roles()
            ->where(function ($q): void {
                foreach (CommunityRole::PERMISSIONS as $perm) {
                    $q->orWhere($perm, true);
                }
            })
            ->with(['users' => function ($q) use ($excludeModIds): void {
                $q->whereNotIn('users.id', $excludeModIds)
                    ->whereIn('users.id', function ($sub): void {
                        $sub->select('user_id')
                            ->from('community_user')
                            ->where('community_id', $this->id);
                    })
                    ->orderBy('users.name')
                    ->select(['users.id', 'users.name', 'users.username', 'users.avatar', 'users.is_developer']);
            }])
            ->get();

        $moderatorsByUser = [];
        foreach ($modRoles as $role) {
            foreach ($role->users as $modUser) {
                if (! isset($moderatorsByUser[$modUser->id])) {
                    $moderatorsByUser[$modUser->id] = [
                        'user' => $modUser,
                        'roles' => collect(),
                    ];
                }
                $moderatorsByUser[$modUser->id]['roles']->push($role);
            }
        }

        $moderators = collect($moderatorsByUser)
            ->sortBy(fn (array $entry) => strtolower((string) $entry['user']->name))
            ->values();

        return [
            'owner' => $owner,
            'admins' => $admins,
            'moderators' => $moderators,
        ];
    }

    public function canAccessChat(?User $user): bool
    {
        if ($user === null || ! $this->chat_enabled) {
            return false;
        }

        if ($user->isDeveloper()) {
            return true;
        }

        return ($this->isMember($user) || $this->isCreator($user)) && ! $this->isBanned($user);
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $column = $field ?? $this->getRouteKeyName();

        if ($column === 'slug') {
            return $this->whereRaw('LOWER(slug) = LOWER(?)', [(string) $value])->first();
        }

        return parent::resolveRouteBinding($value, $field);
    }

    public function resolveSoftDeletableRouteBinding($value, $field = null)
    {
        $column = $field ?? $this->getRouteKeyName();

        if ($column === 'slug') {
            return $this->withTrashed()->whereRaw('LOWER(slug) = LOWER(?)', [(string) $value])->first();
        }

        return parent::resolveSoftDeletableRouteBinding($value, $field);
    }

    public function wasDeletedByStaff(): bool
    {
        return $this->trashed()
            && $this->deleted_by_id !== null
            && $this->deleted_by_id !== $this->creator_id;
    }

    public function canBeRestoredBy(?User $user): bool
    {
        if ($user === null || ! $this->trashed()) {
            return false;
        }

        if ($user->isDeveloper()) {
            return true;
        }

        return $this->isCreator($user) && ! $this->wasDeletedByStaff();
    }

    public function scheduledPurgeAt(): ?Carbon
    {
        return $this->deleted_at?->copy()->addDays(self::SOFT_DELETE_GRACE_DAYS);
    }

    public function daysUntilPurge(): int
    {
        if (! $this->trashed() || $this->scheduledPurgeAt() === null) {
            return 0;
        }

        return max(0, (int) ceil(now()->diffInSeconds($this->scheduledPurgeAt(), false) / 86400));
    }

    /**
     * Get creator, non-banned co-Admins, and non-banned custom moderators with >= 1 permission.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    public function staffNotificationRecipients(?int $excludeUserId = null): \Illuminate\Support\Collection
    {
        $adminIds = $this->members()
            ->wherePivot('role', 'admin')
            ->pluck('users.id')
            ->all();

        $roleUserIds = DB::table('community_role_user')
            ->join('community_roles', 'community_roles.id', '=', 'community_role_user.community_role_id')
            ->where('community_roles.community_id', $this->id)
            ->where(function ($q): void {
                foreach (CommunityRole::PERMISSIONS as $perm) {
                    $q->orWhere("community_roles.{$perm}", true);
                }
            })
            ->pluck('community_role_user.user_id')
            ->all();

        $bannedIds = $this->activeBans()->pluck('user_id')->all();

        $candidateIds = array_unique(array_merge([$this->creator_id], $adminIds, $roleUserIds));
        $candidateIds = array_values(array_diff($candidateIds, $bannedIds, $excludeUserId !== null ? [$excludeUserId] : []));

        if ($candidateIds === []) {
            return collect();
        }

        return User::whereIn('id', $candidateIds)->get();
    }

    public function isPrivate(): bool
    {
        return $this->visibility === 'private';
    }

    public function isPublic(): bool
    {
        return ! $this->isPrivate();
    }

    public function isCreator(?User $user): bool
    {
        return $user !== null && $user->id === $this->creator_id;
    }

    public function isMember(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $this->members()->where('user_id', $user->id)->exists();
    }

    public function isRegularBanned(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $this->activeBans()->where('user_id', $user->id)->exists();
    }

    public function isRegularAdmin(?User $user): bool
    {
        if ($user === null || $this->isRegularBanned($user)) {
            return false;
        }

        if ($this->isCreator($user)) {
            return true;
        }

        return $this->members()
            ->where('user_id', $user->id)
            ->wherePivot('role', 'admin')
            ->exists();
    }

    public function hasRegularPermission(?User $user, string $permission): bool
    {
        if ($user === null || ! in_array($permission, CommunityRole::PERMISSIONS, true)) {
            return false;
        }

        if ($this->isRegularBanned($user)) {
            return false;
        }

        if ($this->isRegularAdmin($user)) {
            return true;
        }

        if (! $this->isMember($user)) {
            return false;
        }

        return $this->roles()
            ->where($permission, true)
            ->whereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->exists();
    }

    public function isAdmin(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->isDeveloper()) {
            return true;
        }

        return $this->isRegularAdmin($user);
    }

    public function activeBanFor(?User $user): ?CommunityBan
    {
        if ($user === null || $user->isDeveloper()) {
            return null;
        }

        return $this->activeBans()->where('user_id', $user->id)->first();
    }

    public function isBanned(?User $user): bool
    {
        return $this->activeBanFor($user) !== null;
    }

    public function hasPermission(?User $user, string $permission): bool
    {
        if ($user === null || ! in_array($permission, CommunityRole::PERMISSIONS, true)) {
            return false;
        }

        if ($user->isDeveloper()) {
            return true;
        }

        return $this->hasRegularPermission($user, $permission);
    }

    public function hasAnyModPermission(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->isDeveloper()) {
            return true;
        }

        if ($this->isRegularBanned($user)) {
            return false;
        }

        if ($this->isRegularAdmin($user)) {
            return true;
        }

        if (! $this->isMember($user)) {
            return false;
        }

        return $this->roles()
            ->where(function ($q) {
                foreach (CommunityRole::PERMISSIONS as $perm) {
                    $q->orWhere($perm, true);
                }
            })
            ->whereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->exists();
    }

    public function canModerateMember(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return false;
        }

        if ($target->isDeveloper()) {
            return false;
        }

        if ($actor->isDeveloper()) {
            return true;
        }

        if ($this->isCreator($target)) {
            return false;
        }

        if ($this->isCreator($actor)) {
            return true;
        }

        if ($this->isRegularAdmin($actor)) {
            return ! $this->isRegularAdmin($target);
        }

        // Custom moderators cannot kick or ban Admins or other moderators
        return ! $this->isRegularAdmin($target) && ! $this->hasAnyModPermission($target);
    }

    public function canEditPost(?User $actor, Post $post): bool
    {
        if ($actor === null || $actor->id !== $post->user_id) {
            return false;
        }

        if ($this->isBanned($actor)) {
            return false;
        }

        return true;
    }

    public function canDeletePost(?User $actor, Post $post): bool
    {
        if ($actor === null) {
            return false;
        }

        if ($actor->id === $post->user_id) {
            return true;
        }

        $author = $post->relationLoaded('user') ? $post->user : $post->user()->first();
        if ($author?->isDeveloper()) {
            return false;
        }

        return $this->hasPermission($actor, 'delete_posts');
    }

    public function canDeleteComment(?User $actor, Comment $comment): bool
    {
        if ($actor === null) {
            return false;
        }

        if ($actor->id === $comment->user_id) {
            return true;
        }

        $author = $comment->relationLoaded('user') ? $comment->user : $comment->user()->first();
        if ($author?->isDeveloper()) {
            return false;
        }

        return $this->hasPermission($actor, 'delete_comments');
    }

    public function canViewContent(?User $user): bool
    {
        if ($user?->isDeveloper()) {
            return true;
        }

        if ($this->isPublic()) {
            return true;
        }

        if ($user === null || $this->isBanned($user)) {
            return false;
        }

        return $this->isCreator($user) || $this->isMember($user);
    }

    public function canCreatePost(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->isDeveloper()) {
            return true;
        }

        if ($this->isBanned($user)) {
            return false;
        }

        if ($this->isPrivate()) {
            return $this->isCreator($user) || $this->isMember($user);
        }

        return true;
    }

    public function canComment(?User $user): bool
    {
        return $this->canCreatePost($user);
    }

    public function canVote(?User $user): bool
    {
        return $this->canComment($user);
    }

    public function bypassesPostApproval(?User $user): bool
    {
        return $this->hasPermission($user, 'approve_posts');
    }

    public function detachUserRoles(int $userId): void
    {
        $roleIds = $this->roles()->pluck('id');
        if ($roleIds->isNotEmpty()) {
            DB::table('community_role_user')
                ->where('user_id', $userId)
                ->whereIn('community_role_id', $roleIds)
                ->delete();
        }
    }

    /**
     * Get non-banned Admins and custom moderators who hold the given permission.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    public function modRecipientsForPermission(string $permission, ?int $excludeUserId = null): \Illuminate\Support\Collection
    {
        $adminIds = $this->members()
            ->wherePivot('role', 'admin')
            ->pluck('users.id')
            ->all();

        $roleUserIds = in_array($permission, CommunityRole::PERMISSIONS, true)
            ? DB::table('community_role_user')
                ->join('community_roles', 'community_roles.id', '=', 'community_role_user.community_role_id')
                ->where('community_roles.community_id', $this->id)
                ->where("community_roles.{$permission}", true)
                ->pluck('community_role_user.user_id')
                ->all()
            : [];

        $bannedIds = $this->activeBans()->pluck('user_id')->all();

        $candidateIds = array_unique(array_merge([$this->creator_id], $adminIds, $roleUserIds));
        $candidateIds = array_values(array_diff($candidateIds, $bannedIds, $excludeUserId !== null ? [$excludeUserId] : []));

        if ($candidateIds === []) {
            return collect();
        }

        return User::whereIn('id', $candidateIds)->get();
    }

    /**
     * Fetch developer status, admin status, and custom roles for a list of user IDs.
     *
     * @param  array<int, int>  $userIds
     * @return array<int, array{is_developer: bool, is_admin: bool, roles: \Illuminate\Support\Collection<int, CommunityRole>}>
     */
    public function roleBadgesForUsers(array $userIds): array
    {
        $uniqueIds = array_values(array_unique(array_filter($userIds)));
        if ($uniqueIds === []) {
            return [];
        }

        $devIds = User::whereIn('id', $uniqueIds)
            ->where('is_developer', true)
            ->pluck('id')
            ->flip();

        $adminIds = $this->members()
            ->whereIn('users.id', $uniqueIds)
            ->wherePivot('role', 'admin')
            ->pluck('users.id')
            ->flip();

        $roleRows = DB::table('community_role_user')
            ->join('community_roles', 'community_roles.id', '=', 'community_role_user.community_role_id')
            ->where('community_roles.community_id', $this->id)
            ->whereIn('community_role_user.user_id', $uniqueIds)
            ->select([
                'community_role_user.user_id',
                'community_roles.id',
                'community_roles.name',
                'community_roles.color',
            ])
            ->orderBy('community_roles.name')
            ->get()
            ->groupBy('user_id');

        $result = [];
        foreach ($uniqueIds as $uid) {
            $result[$uid] = [
                'is_developer' => $devIds->has($uid),
                'is_admin' => $uid === $this->creator_id || $adminIds->has($uid),
                'roles' => $roleRows->get($uid, collect()),
            ];
        }

        return $result;
    }
}
