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

#[Fillable(['name', 'username', 'email', 'password', 'avatar', 'banner', 'bio', 'notify_social', 'notify_community', 'notify_mod_queue'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            $paths = array_values(array_filter([$user->avatar, $user->banner]));
            if ($paths !== []) {
                Storage::disk(config('images.disk', 'public'))->delete($paths);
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
