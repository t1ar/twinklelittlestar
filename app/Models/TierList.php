<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TierList extends Model
{
    protected $fillable = [
        'post_id',
        'title',
        'remixed_from_post_id',
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function remixedFromPost()
    {
        return $this->belongsTo(Post::class, 'remixed_from_post_id');
    }

    public function tiers()
    {
        return $this->hasMany(TierListTier::class)->orderBy('position')->orderBy('id');
    }

    public function items()
    {
        return $this->hasMany(TierListItem::class)->orderBy('position')->orderBy('id');
    }
}
