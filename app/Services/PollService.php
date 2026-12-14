<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\PollVote;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PollService
{
    /**
     * @return array<string, mixed>
     */
    public function present(Poll $poll, ?User $user): array
    {
        $poll->loadMissing(['options', 'post.community']);

        $presented = $this->presentMany(collect([$poll]), $user);

        return $presented[$poll->id] ?? [];
    }

    /**
     * @param  Collection<int, Post>  $posts
     * @return array<int, array<string, mixed>> Keyed by post_id
     */
    public function presentForPosts(Collection $posts, ?User $user): array
    {
        $polls = $posts
            ->map(fn (Post $post) => $post->poll)
            ->filter(fn ($poll) => $poll instanceof Poll)
            ->values();

        if ($polls->isEmpty()) {
            return [];
        }

        $polls->each(fn (Poll $poll) => $poll->loadMissing(['options', 'post.community']));

        $byPollId = $this->presentMany($polls, $user);

        $result = [];
        foreach ($polls as $poll) {
            if (isset($byPollId[$poll->id])) {
                $result[$poll->post_id] = $byPollId[$poll->id];
            }
        }

        return $result;
    }

    /**
     * @param  Collection<int, Poll>  $polls
     * @return array<int, array<string, mixed>> Keyed by poll_id
     */
    public function presentMany(Collection $polls, ?User $user): array
    {
        if ($polls->isEmpty()) {
            return [];
        }

        $pollIds = $polls->pluck('id')->all();

        $optionCounts = PollVote::query()
            ->whereIn('poll_id', $pollIds)
            ->selectRaw('poll_option_id, COUNT(*) as cnt')
            ->groupBy('poll_option_id')
            ->pluck('cnt', 'poll_option_id');

        $voterCounts = PollVote::query()
            ->whereIn('poll_id', $pollIds)
            ->selectRaw('poll_id, COUNT(DISTINCT user_id) as cnt')
            ->groupBy('poll_id')
            ->pluck('cnt', 'poll_id');

        $userVotesByPoll = $user !== null
            ? PollVote::query()
                ->whereIn('poll_id', $pollIds)
                ->where('user_id', $user->id)
                ->get(['poll_id', 'poll_option_id'])
                ->groupBy('poll_id')
                ->map(fn (Collection $rows) => $rows->pluck('poll_option_id')->map(fn ($id) => (int) $id)->values()->all())
            : collect();

        $output = [];
        foreach ($polls as $poll) {
            $totalVoters = (int) ($voterCounts[$poll->id] ?? 0);
            $userOptionIds = $userVotesByPoll->get($poll->id, []);
            $isClosed = $poll->isClosed();

            $options = [];
            $totalVotes = 0;
            foreach ($poll->options as $opt) {
                $count = (int) ($optionCounts[$opt->id] ?? 0);
                $totalVotes += $count;
                $percentage = $totalVoters > 0 ? round(($count / $totalVoters) * 100, 1) : 0.0;

                $options[] = [
                    'id' => (int) $opt->id,
                    'label' => $opt->label,
                    'votes_count' => $count,
                    'percentage' => $percentage,
                ];
            }

            $output[$poll->id] = [
                'id' => (int) $poll->id,
                'post_id' => (int) $poll->post_id,
                'question' => $poll->question,
                'allow_multiple' => (bool) $poll->allow_multiple,
                'is_closed' => $isClosed,
                'closes_at' => $poll->closes_at?->toIso8601String(),
                'closes_at_human' => $poll->closes_at?->diffForHumans(),
                'closed_at' => $poll->closed_at?->toIso8601String(),
                'total_voters' => $totalVoters,
                'total_votes' => $totalVotes,
                'user_option_ids' => $userOptionIds,
                'has_voted' => $userOptionIds !== [],
                'vote_url' => route('polls.vote', $poll),
                'close_url' => route('polls.close', $poll),
                'can_close' => $poll->canClose($user),
                'options' => $options,
            ];
        }

        return $output;
    }

    /**
     * @param  array<int, int|string>  $optionIds
     * @return array<string, mixed>
     */
    public function vote(Poll $poll, User $user, array $optionIds): array
    {
        $normalizedIds = array_values(array_unique(array_map('intval', $optionIds)));

        DB::transaction(function () use ($poll, $user, $normalizedIds): void {
            /** @var Poll $locked */
            $locked = Poll::query()->whereKey($poll->id)->lockForUpdate()->firstOrFail();

            if ($locked->isClosed()) {
                throw ValidationException::withMessages([
                    'poll' => 'This poll is closed.',
                ]);
            }

            $validIds = $locked->options()->pluck('id')->map(fn ($id) => (int) $id)->all();

            foreach ($normalizedIds as $optId) {
                if (! in_array($optId, $validIds, true)) {
                    throw ValidationException::withMessages([
                        'option_ids' => 'Invalid poll option selected.',
                    ]);
                }
            }

            if (! $locked->allow_multiple && count($normalizedIds) > 1) {
                throw ValidationException::withMessages([
                    'option_ids' => 'This poll only allows a single choice.',
                ]);
            }

            PollVote::query()
                ->where('poll_id', $locked->id)
                ->where('user_id', $user->id)
                ->delete();

            if ($normalizedIds !== []) {
                $now = now();
                $rows = array_map(fn (int $optId) => [
                    'poll_id' => $locked->id,
                    'poll_option_id' => $optId,
                    'user_id' => $user->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $normalizedIds);

                PollVote::query()->insert($rows);
            }
        });

        return $this->present($poll->fresh(['options', 'post.community']), $user);
    }

    public function close(Poll $poll, User $user): Poll
    {
        if (! $poll->isClosed()) {
            $poll->forceFill([
                'closed_at' => now(),
                'closed_by' => $user->id,
            ])->save();
        }

        return $poll;
    }
}
