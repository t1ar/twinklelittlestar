<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Services\ContentModerationService;
use App\Services\DeveloperAuditService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CommentController extends Controller
{
    public function store(Request $request, Post $post, NotificationService $notifications, ContentModerationService $moderation)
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

        $moderation->assertAllowed(
            [$data['body']],
            [],
            'body',
            [
                'user_id' => $request->user()->id,
                'community_id' => $post->community_id,
                'content_type' => 'comment',
            ]
        );

        $comment = $post->comments()->create([
            'user_id'   => $request->user()->id,
            'parent_id' => $data['parent_id'] ?? null,
            'body'      => $data['body'],
        ]);

        $notifications->commentCreated($comment, $post, $parent, $request->user());

        return back();
    }

    public function destroy(Request $request, Comment $comment, NotificationService $notifications, DeveloperAuditService $audit)
    {
        $user = $request->user();
        $community = $comment->post->community;
        $wasRegular = $user->id === $comment->user_id || $community->hasRegularPermission($user, 'delete_comments');

        abort_unless($community->canDeleteComment($user, $comment), 403);

        if ($user->id !== $comment->user_id) {
            $notifications->commentDeletedByMod($comment, $user);
        }

        $audit->logIfSudo(
            $user,
            $community,
            $wasRegular,
            'sudo.comment.deleted',
            'comment',
            $comment->id,
            Str::limit($comment->body, 80),
            ['post_id' => $comment->post_id, 'author_id' => $comment->user_id]
        );

        $comment->delete(); // replies are deleted too (cascade in the migration)

        return back();
    }
}
