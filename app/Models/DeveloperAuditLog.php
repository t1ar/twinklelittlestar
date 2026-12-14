<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeveloperAuditLog extends Model
{
    protected $fillable = [
        'actor_id',
        'action',
        'target_type',
        'target_id',
        'target_label',
        'community_id',
        'details',
    ];

    protected $casts = [
        'details' => 'array',
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function community()
    {
        return $this->belongsTo(Community::class)->withTrashed();
    }
}
