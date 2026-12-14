<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TierListTier extends Model
{
    public const COLORS = [
        'red',
        'orange',
        'amber',
        'green',
        'teal',
        'blue',
        'indigo',
        'purple',
        'pink',
        'slate',
    ];

    public const DEFAULT_TIERS = [
        ['label' => 'S', 'color' => 'red'],
        ['label' => 'A', 'color' => 'orange'],
        ['label' => 'B', 'color' => 'amber'],
        ['label' => 'C', 'color' => 'green'],
        ['label' => 'D', 'color' => 'blue'],
    ];

    protected $fillable = [
        'tier_list_id',
        'label',
        'color',
        'position',
    ];

    public function tierList()
    {
        return $this->belongsTo(TierList::class);
    }

    public function items()
    {
        return $this->hasMany(TierListItem::class, 'tier_list_tier_id')->orderBy('position')->orderBy('id');
    }

    public static function badgeClasses(string $color): string
    {
        return match ($color) {
            'red' => 'bg-rose-500/90 text-white border-rose-400/40',
            'orange' => 'bg-orange-500/90 text-white border-orange-400/40',
            'amber' => 'bg-amber-400/95 text-slate-950 border-amber-300/50',
            'green' => 'bg-emerald-500/90 text-white border-emerald-400/40',
            'teal' => 'bg-teal-500/90 text-white border-teal-400/40',
            'blue' => 'bg-sky-500/90 text-white border-sky-400/40',
            'indigo' => 'bg-indigo-500/90 text-white border-indigo-400/40',
            'purple' => 'bg-purple-500/90 text-white border-purple-400/40',
            'pink' => 'bg-pink-500/90 text-white border-pink-400/40',
            default => 'bg-slate-500/90 text-white border-slate-400/40',
        };
    }

    /**
     * @return array{bg: string, fg: string}
     */
    public static function canvasColors(string $color): array
    {
        return match ($color) {
            'red' => ['bg' => '#f43f5e', 'fg' => '#ffffff'],
            'orange' => ['bg' => '#f97316', 'fg' => '#ffffff'],
            'amber' => ['bg' => '#fbbf24', 'fg' => '#0f172a'],
            'green' => ['bg' => '#10b981', 'fg' => '#ffffff'],
            'teal' => ['bg' => '#14b8a6', 'fg' => '#ffffff'],
            'blue' => ['bg' => '#0ea5e9', 'fg' => '#ffffff'],
            'indigo' => ['bg' => '#6366f1', 'fg' => '#ffffff'],
            'purple' => ['bg' => '#a855f7', 'fg' => '#ffffff'],
            'pink' => ['bg' => '#ec4899', 'fg' => '#ffffff'],
            default => ['bg' => '#64748b', 'fg' => '#ffffff'],
        };
    }
}
