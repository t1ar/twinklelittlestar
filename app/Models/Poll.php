<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Poll extends Model
{
    protected $fillable = [
        'post_id',
        'question',
        'allow_multiple',
        'closes_at',
        'closed_at',
        'closed_by',
    ];

    protected $casts = [
        'allow_multiple' => 'boolean',
        'closes_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function options()
    {
        return $this->hasMany(PollOption::class)->orderBy('position')->orderBy('id');
    }

    public function votes()
    {
        return $this->hasMany(PollVote::class);
    }

    public function closedByUser()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null
            || ($this->closes_at !== null && $this->closes_at->isPast());
    }

    public function canClose(?User $user): bool
    {
        if ($user === null || $this->isClosed()) {
            return false;
        }

        $post = $this->post;
        if ($post === null || $post->community === null) {
            return false;
        }

        return $post->community->canDeletePost($user, $post);
    }
}
