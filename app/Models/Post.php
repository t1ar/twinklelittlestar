<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Post extends Model
{
    protected $fillable = ['user_id', 'community_id', 'title', 'body', 'url'];

    protected static function booted(): void
    {
        static::deleting(function (Post $post): void {
            $paths = $post->images()
                ->get(['path', 'thumb_path'])
                ->flatMap(fn (PostImage $image) => [$image->path, $image->thumb_path])
                ->filter()
                ->values()
                ->all();

            if ($paths !== []) {
                Storage::disk(config('images.disk', 'public'))->delete($paths);
            }
        });
    }

    public function user()      { return $this->belongsTo(User::class); }
    public function community() { return $this->belongsTo(Community::class); }
    public function comments()  { return $this->hasMany(Comment::class); }
    public function votes()     { return $this->morphMany(Vote::class, 'votable'); }
    public function images()    { return $this->hasMany(PostImage::class)->orderBy('position'); }
}
