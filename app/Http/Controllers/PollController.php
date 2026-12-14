<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Services\DeveloperAuditService;
use App\Services\PollService;
use Illuminate\Http\Request;

class PollController extends Controller
{
    public function vote(Request $request, Poll $poll, PollService $polls)
    {
        $user = $request->user();
        $poll->loadMissing(['post.community', 'options']);
        $post = $poll->post;
        $community = $post->community;
        abort_if($community === null, 404);

        abort_unless($post->isApproved() && $community->canVote($user), 403);

        if ($poll->isClosed()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'This poll is closed.'], 422);
            }

            return back()->withErrors(['poll' => 'This poll is closed.']);
        }

        $data = $request->validate([
            'option_ids' => ['present', 'array'],
            'option_ids.*' => ['integer'],
        ]);

        $payload = $polls->vote($poll, $user, $data['option_ids']);

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return back();
    }

    public function close(Request $request, Poll $poll, PollService $polls, DeveloperAuditService $audit)
    {
        $user = $request->user();
        $poll->loadMissing(['post.community', 'options']);
        $post = $poll->post;
        $community = $post->community;
        abort_if($community === null, 404);

        $wasRegular = $user->id === $post->user_id || $community->hasRegularPermission($user, 'delete_posts');
        abort_unless($poll->canClose($user), 403);

        $polls->close($poll, $user);

        $audit->logIfSudo(
            $user,
            $community,
            $wasRegular,
            'sudo.poll.closed',
            'poll',
            $poll->id,
            $poll->question ?: $post->title,
            ['post_id' => $post->id]
        );

        if ($request->expectsJson()) {
            return response()->json($polls->present($poll->fresh(['options', 'post.community']), $user));
        }

        return back()->with('status', 'Poll closed.');
    }
}
