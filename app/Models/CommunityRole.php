<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunityRole extends Model
{
    public const PERMISSIONS = [
        'delete_posts',
        'delete_comments',
        'kick_members',
        'ban_members',
        'approve_posts',
        'manage_join_requests',
    ];

    public const COLORS = [
        'gold' => 'Gold',
        'sky' => 'Sky',
        'emerald' => 'Emerald',
        'rose' => 'Rose',
        'purple' => 'Purple',
        'amber' => 'Amber',
        'indigo' => 'Indigo',
        'slate' => 'Slate',
    ];

    protected $fillable = [
        'community_id',
        'name',
        'color',
        'delete_posts',
        'delete_comments',
        'kick_members',
        'ban_members',
        'approve_posts',
        'manage_join_requests',
    ];

    protected $casts = [
        'delete_posts' => 'boolean',
        'delete_comments' => 'boolean',
        'kick_members' => 'boolean',
        'ban_members' => 'boolean',
        'approve_posts' => 'boolean',
        'manage_join_requests' => 'boolean',
    ];

    public function community()
    {
        return $this->belongsTo(Community::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'community_role_user')->withTimestamps();
    }
}
