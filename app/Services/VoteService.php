<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class VoteService
{
    /**
     * Cast, toggle off, or switch a user's vote on a post or comment.
     *
     * @return array{score: int, user_vote: int}
     */
    public function cast(User $user, Post|Comment $votable, int $value): array
    {
        if (! in_array($value, [1, -1], true)) {
            throw new InvalidArgumentException('Vote value must be 1 or -1.');
        }

        return DB::transaction(function () use ($user, $votable, $value): array {
            $votable->newQuery()->whereKey($votable->getKey())->lockForUpdate()->first();

            $existing = $votable->votes()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing === null) {
                $votable->votes()->create([
                    'user_id' => $user->id,
                    'value' => $value,
                ]);
                $userVote = $value;
            } elseif ((int) $existing->value === $value) {
                $existing->delete();
                $userVote = 0;
            } else {
                $existing->update(['value' => $value]);
                $userVote = $value;
            }

            $score = (int) $votable->votes()->sum('value');
            $votable->forceFill(['score' => $score])->save();

            return [
                'score' => $score,
                'user_vote' => $userVote,
            ];
        });
    }

    /**
     * Fetch the current user's vote values keyed by votable ID.
     *
     * @param  array<int, int|string>  $votableIds
     * @return array<int, int>
     */
    public function userVotesFor(?User $user, string $votableType, array $votableIds): array
    {
        $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $votableIds))));
        if ($user === null || $uniqueIds === []) {
            return [];
        }

        return Vote::where('user_id', $user->id)
            ->where('votable_type', $votableType)
            ->whereIn('votable_id', $uniqueIds)
            ->pluck('value', 'votable_id')
            ->map(fn ($value) => (int) $value)
            ->all();
    }

    public function userVoteFor(?User $user, Post|Comment $votable): int
    {
        return $this->userVotesFor($user, $votable::class, [$votable->getKey()])[$votable->getKey()] ?? 0;
    }
}
