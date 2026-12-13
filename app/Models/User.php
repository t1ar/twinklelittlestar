<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'notify_social', 'notify_community', 'notify_mod_queue'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public function posts()       { return $this->hasMany(Post::class); }
    public function comments()    { return $this->hasMany(Comment::class); }
    public function votes()       { return $this->hasMany(Vote::class); }
    public function communities() { return $this->belongsToMany(Community::class)->withPivot('role')->withTimestamps(); }
    public function communityRoles() { return $this->belongsToMany(CommunityRole::class, 'community_role_user')->withTimestamps(); }
    public function communityBans()  { return $this->hasMany(CommunityBan::class); }
    public function communityJoinRequests() { return $this->hasMany(CommunityJoinRequest::class); }
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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