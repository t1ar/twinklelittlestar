<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Services\VoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VoteController extends Controller
{
    public function votePost(Request $request, Post $post, VoteService $votes): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $community = $post->community;
        abort_if($community === null, 404);

        abort_unless($post->isApproved() && $community->canVote($user), 403);

        $data = $request->validate([
            'value' => ['required', 'integer', 'in:1,-1'],
        ]);

        $result = $votes->cast($user, $post, (int) $data['value']);

        return $request->expectsJson()
            ? response()->json($result)
            : back();
    }

    public function voteComment(Request $request, Comment $comment, VoteService $votes): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $post = $comment->post;
        $community = $post->community;
        abort_if($community === null, 404);

        abort_unless($post->isApproved() && $community->canVote($user), 403);

        $data = $request->validate([
            'value' => ['required', 'integer', 'in:1,-1'],
        ]);

        $result = $votes->cast($user, $comment, (int) $data['value']);

        return $request->expectsJson()
            ? response()->json($result)
            : back();
    }
}
