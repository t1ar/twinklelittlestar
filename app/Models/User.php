<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'username', 'email', 'password', 'avatar', 'banner', 'bio', 'notify_social', 'notify_community', 'notify_mod_queue', 'feed_view', 'theme_mode', 'allow_dms'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            $disk = Storage::disk(config('images.disk', 'public'));

            $userPaths = array_values(array_filter([$user->avatar, $user->banner]));

            $postImagePaths = PostImage::whereIn('post_id', $user->posts()->select('id'))
                ->get(['path', 'thumb_path'])
                ->flatMap(fn (PostImage $image) => [$image->path, $image->thumb_path])
                ->all();

            $createdCommunities = Community::where('creator_id', $user->id)->get(['id', 'avatar', 'banner']);
            $communityMediaPaths = $createdCommunities
                ->flatMap(fn (Community $c) => [$c->avatar, $c->banner])
                ->all();
            $communityPostImagePaths = $createdCommunities->isNotEmpty()
                ? PostImage::whereIn(
                    'post_id',
                    Post::whereIn('community_id', $createdCommunities->pluck('id'))->select('id')
                )
                    ->get(['path', 'thumb_path'])
                    ->flatMap(fn (PostImage $image) => [$image->path, $image->thumb_path])
                    ->all()
                : [];

            $paths = array_values(array_unique(array_filter(array_merge(
                $userPaths,
                $postImagePaths,
                $communityMediaPaths,
                $communityPostImagePaths,
            ))));

            if ($paths !== []) {
                $disk->delete($paths);
            }
        });
    }

    public function posts()       { return $this->hasMany(Post::class); }
    public function comments()    { return $this->hasMany(Comment::class); }
    public function votes()       { return $this->hasMany(Vote::class); }
    public function communities() { return $this->belongsToMany(Community::class)->withPivot('role')->withTimestamps(); }
    public function communityRoles() { return $this->belongsToMany(CommunityRole::class, 'community_role_user')->withTimestamps(); }
    public function communityBans()  { return $this->hasMany(CommunityBan::class); }
    public function communityJoinRequests() { return $this->hasMany(CommunityJoinRequest::class); }
    public function siteBannedBy() { return $this->belongsTo(User::class, 'site_banned_by'); }
    public function conversations() { return $this->belongsToMany(Conversation::class, 'conversation_participants')->withPivot(['last_read_at', 'last_read_message_id'])->withTimestamps(); }
    public function conversationParticipants() { return $this->hasMany(ConversationParticipant::class); }
    public function messages() { return $this->hasMany(Message::class); }
    public function blockedUsers() { return $this->belongsToMany(User::class, 'user_blocks', 'blocker_id', 'blocked_id')->withTimestamps(); }
    public function blockedByUsers() { return $this->belongsToMany(User::class, 'user_blocks', 'blocked_id', 'blocker_id')->withTimestamps(); }

    public function hasBlocked(User $other): bool
    {
        return UserBlock::hasBlocked($this->id, $other->id);
    }

    public function isBlockedBy(User $other): bool
    {
        return UserBlock::hasBlocked($other->id, $this->id);
    }

    public function isDeveloper(): bool
    {
        return (bool) $this->is_developer;
    }

    public function hasPassword(): bool
    {
        return filled($this->password);
    }

    public function isSiteBanned(): bool
    {
        if ($this->site_banned_at === null) {
            return false;
        }

        return $this->site_ban_expires_at === null || $this->site_ban_expires_at->isFuture();
    }

    public function siteBanMessage(): string
    {
        $expiry = $this->site_ban_expires_at !== null
            ? 'until '.$this->site_ban_expires_at->format('M j, Y H:i').' UTC'
            : 'permanently';

        $reason = trim((string) $this->site_ban_reason);

        return $reason !== ''
            ? "Your account has been banned from Twinkle Little Star {$expiry}. Reason: {$reason}"
            : "Your account has been banned from Twinkle Little Star {$expiry}.";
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

    public function getInitialsAttribute(): string
    {
        return strtoupper(substr(trim((string) $this->name), 0, 1) ?: 'T');
    }

    public function totalKarma(): int
    {
        return (int) $this->posts()->sum('score') + (int) $this->comments()->sum('score');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notify_social' => 'boolean',
            'notify_community' => 'boolean',
            'notify_mod_queue' => 'boolean',
            'allow_dms' => 'boolean',
            'is_developer' => 'boolean',
            'site_banned_at' => 'datetime',
            'site_ban_expires_at' => 'datetime',
        ];
    }

    public function wantsNotification(string $category, bool $mandatory = false): bool
    {
        if ($mandatory || $category === 'security') {
            return true;
        }

        return match ($category) {
            'social' => (bool) ($this->notify_social ?? true),
            'community' => (bool) ($this->notify_community ?? true),
            'mod_queue' => (bool) ($this->notify_mod_queue ?? true),
            default => true,
        };
    }
}
