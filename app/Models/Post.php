<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Post extends Model
{
    protected $fillable = [
        'user_id',
        'community_id',
        'flair_id',
        'title',
        'body',
        'url',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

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

            $commentIds = $post->comments()->pluck('id');
            if ($commentIds->isNotEmpty()) {
                Vote::where('votable_type', Comment::class)
                    ->whereIn('votable_id', $commentIds)
                    ->delete();
            }
            $post->votes()->delete();
        });
    }

    public function user()      { return $this->belongsTo(User::class); }
    public function community() { return $this->belongsTo(Community::class); }
    public function comments()  { return $this->hasMany(Comment::class); }
    public function votes()     { return $this->morphMany(Vote::class, 'votable'); }
    public function images()    { return $this->hasMany(PostImage::class)->orderBy('position'); }
    public function reviewer()  { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function flair()     { return $this->belongsTo(CommunityFlair::class, 'flair_id'); }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function isApproved(): bool
    {
        return ($this->status ?? 'approved') === 'approved';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
