<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Post $post, NotificationService $notifications)
    {
        abort_unless($post->isApproved(), 403);
        abort_unless($post->community->canComment($request->user()), 403);

        $data = $request->validate([
            'body'      => ['required', 'string', 'max:5000'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
        ]);

        // a reply must belong to a comment on the same post
        $parent = null;
        if (! empty($data['parent_id'])) {
            $parent = Comment::findOrFail($data['parent_id']);
            abort_unless($parent->post_id === $post->id, 422);
        }

        $comment = $post->comments()->create([
            'user_id'   => $request->user()->id,
            'parent_id' => $data['parent_id'] ?? null,
            'body'      => $data['body'],
        ]);

        $notifications->commentCreated($comment, $post, $parent, $request->user());

        return back();
    }

    public function destroy(Request $request, Comment $comment, NotificationService $notifications)
    {
        $user = $request->user();

        abort_unless(
            $user->id === $comment->user_id
                || $comment->post->community->hasPermission($user, 'delete_comments'),
            403
        );

        if ($user->id !== $comment->user_id) {
            $notifications->commentDeletedByMod($comment, $user);
        }

        $comment->delete(); // replies are deleted too (cascade in the migration)

        return back();
    }
}
