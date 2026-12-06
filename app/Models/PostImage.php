<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PostImage extends Model
{
    protected $fillable = [
        'post_id',
        'path',
        'thumb_path',
        'width',
        'height',
        'size_bytes',
        'position',
    ];

    protected $casts = [
        'width' => 'integer',
        'height' => 'integer',
        'size_bytes' => 'integer',
        'position' => 'integer',
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk(config('images.disk', 'public'))->url($this->path);
    }

    public function getThumbUrlAttribute(): string
    {
        return Storage::disk(config('images.disk', 'public'))->url($this->thumb_path);
    }
}
