<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = [
        'conversation_id',
        'user_id',
        'body',
        'deleted_at',
        'deleted_by_id',
        'deleted_by_mod',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'deleted_by_mod' => 'boolean',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by_id');
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }

    public function displayPlaceholder(): string
    {
        return $this->deleted_by_mod ? 'Removed by moderator' : 'Message deleted';
    }
}
