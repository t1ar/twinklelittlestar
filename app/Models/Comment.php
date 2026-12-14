<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Comment extends Model
{
    protected $fillable = [
        'user_id',
        'post_id',
        'parent_id',
        'body',
        'image_path',
        'image_thumb_path',
        'image_width',
        'image_height',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Comment $comment): void {
            $rows = self::query()
                ->where('post_id', $comment->post_id)
                ->get(['id', 'parent_id', 'image_path', 'image_thumb_path']);

            $childrenByParent = [];
            $rowsById = [];
            foreach ($rows as $row) {
                $rowsById[$row->id] = $row;
                if ($row->parent_id !== null) {
                    $childrenByParent[$row->parent_id][] = $row->id;
                }
            }

            $subtreeIds = [];
            $queue = [$comment->id];
            while ($queue !== []) {
                $currentId = array_shift($queue);
                $subtreeIds[] = $currentId;
                foreach ($childrenByParent[$currentId] ?? [] as $childId) {
                    $queue[] = $childId;
                }
            }

            Vote::where('votable_type', self::class)
                ->whereIn('votable_id', $subtreeIds)
                ->delete();

            $paths = [];
            foreach ($subtreeIds as $id) {
                $row = $rowsById[$id] ?? null;
                if ($row !== null) {
                    if (! empty($row->image_path)) {
                        $paths[] = $row->image_path;
                    }
                    if (! empty($row->image_thumb_path)) {
                        $paths[] = $row->image_thumb_path;
                    }
                }
            }

            $paths = array_values(array_unique($paths));
            if ($paths !== []) {
                Storage::disk(config('images.disk', 'public'))->delete($paths);
            }
        });
    }

    public function getImageUrlAttribute(): ?string
    {
        return ! empty($this->image_path)
            ? Storage::disk(config('images.disk', 'public'))->url($this->image_path)
            : null;
    }

    public function getImageThumbUrlAttribute(): ?string
    {
        $path = $this->image_thumb_path ?: $this->image_path;

        return ! empty($path)
            ? Storage::disk(config('images.disk', 'public'))->url($path)
            : null;
    }

    public function hasImage(): bool
    {
        return ! empty($this->image_path);
    }

    public function user()     { return $this->belongsTo(User::class); }
    public function post()     { return $this->belongsTo(Post::class); }
    public function parent()   { return $this->belongsTo(Comment::class, 'parent_id'); }
    public function replies()  { return $this->hasMany(Comment::class, 'parent_id'); }
    public function votes()    { return $this->morphMany(Vote::class, 'votable'); }
}
