<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityFlair extends Model
{
    public const MAX_PER_COMMUNITY = 20;

    protected $fillable = [
        'community_id',
        'name',
        'color',
        'is_mod_only',
        'position',
    ];

    protected $casts = [
        'is_mod_only' => 'boolean',
        'position' => 'integer',
    ];

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'flair_id');
    }

    public static function badgeClasses(string $color): string
    {
        return match ($color) {
            'sky' => 'badge-role-sky bg-sky-500/15 text-sky-300 border-sky-400/40',
            'emerald' => 'badge-role-emerald bg-emerald-500/15 text-emerald-300 border-emerald-400/40',
            'rose' => 'badge-role-rose bg-rose-500/15 text-rose-300 border-rose-400/40',
            'purple' => 'badge-role-purple bg-purple-500/15 text-purple-300 border-purple-400/40',
            'amber' => 'badge-role-amber bg-amber-500/15 text-amber-300 border-amber-400/40',
            'indigo' => 'badge-role-indigo bg-indigo-500/15 text-indigo-300 border-indigo-400/40',
            'slate' => 'badge-role-slate bg-slate-500/20 text-slate-200 border-slate-400/40',
            default => 'bg-accent/15 text-accent border-accent/40',
        };
    }
}
