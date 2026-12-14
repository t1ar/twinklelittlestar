<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModerationEvent extends Model
{
    protected $fillable = [
        'user_id',
        'community_id',
        'content_type',
        'driver',
        'decision',
        'categories',
        'scores',
        'max_score',
        'excerpt',
    ];

    protected $casts = [
        'categories' => 'array',
        'scores' => 'array',
        'max_score' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function community()
    {
        return $this->belongsTo(Community::class)->withTrashed();
    }
}
