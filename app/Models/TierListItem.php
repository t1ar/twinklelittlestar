<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class TierListItem extends Model
{
    protected $fillable = [
        'tier_list_id',
        'tier_list_tier_id',
        'label',
        'image_path',
        'width',
        'height',
        'position',
    ];

    public function getImageUrlAttribute(): ?string
    {
        return ! empty($this->image_path)
            ? Storage::disk(config('images.disk', 'public'))->url($this->image_path)
            : null;
    }

    public function tierList()
    {
        return $this->belongsTo(TierList::class);
    }

    public function tier()
    {
        return $this->belongsTo(TierListTier::class, 'tier_list_tier_id');
    }
}
