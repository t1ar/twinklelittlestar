<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityLink extends Model
{
    public const MAX_PER_COMMUNITY = 10;

    public const STYLES = [
        'outline' => 'Outline',
        'primary' => 'Primary Gold',
    ];

    protected $fillable = [
        'community_id',
        'label',
        'url',
        'style',
        'position',
    ];

    protected $casts = [
        'position' => 'integer',
    ];

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }
}
