<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Community extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'avatar',
        'banner',
        'creator_id',
        'visibility',
        'require_post_approval',
    ];

    protected $casts = [
        'require_post_approval' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Community $community): void {
            $paths = array_values(array_filter([$community->avatar, $community->banner]));
            if ($paths !== []) {
                Storage::disk(config('images.disk', 'public'))->delete($paths);
            }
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

    public function getRouteKeyName()
    {
        return 'slug';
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

    public function isAdmin(?User $user): bool
    {
        if ($user === null) {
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

    public function activeBanFor(?User $user): ?CommunityBan
    {
        if ($user === null) {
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

        if ($this->isBanned($user)) {
            return false;
        }

        if ($this->isAdmin($user)) {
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

    public function hasAnyModPermission(?User $user): bool
    {
        if ($user === null || $this->isBanned($user)) {
            return false;
        }

        if ($this->isAdmin($user)) {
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
        if ($actor->id === $target->id || $this->isCreator($target)) {
            return false;
        }

        if ($this->isCreator($actor)) {
            return true;
        }

        if ($this->isAdmin($actor)) {
            return ! $this->isAdmin($target);
        }

        // Custom moderators cannot kick or ban Admins or other moderators
        return ! $this->isAdmin($target) && ! $this->hasAnyModPermission($target);
    }

    public function canViewContent(?User $user): bool
    {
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
        if ($user === null || $this->isBanned($user)) {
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
     * Fetch admin status and custom roles for a list of user IDs in 2 queries.
     *
     * @param  array<int, int>  $userIds
     * @return array<int, array{is_admin: bool, roles: \Illuminate\Support\Collection<int, CommunityRole>}>
     */
    public function roleBadgesForUsers(array $userIds): array
    {
        $uniqueIds = array_values(array_unique(array_filter($userIds)));
        if ($uniqueIds === []) {
            return [];
        }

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
                'is_admin' => $uid === $this->creator_id || $adminIds->has($uid),
                'roles' => $roleRows->get($uid, collect()),
            ];
        }

        return $result;
    }
}
