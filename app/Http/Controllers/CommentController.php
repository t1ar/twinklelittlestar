<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Services\CommentImageService;
use App\Services\ContentModerationService;
use App\Services\DeveloperAuditService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class CommentController extends Controller
{
    public function store(
        Request $request,
        Post $post,
        NotificationService $notifications,
        ContentModerationService $moderation,
        CommentImageService $commentImages,
    ) {
        abort_unless($post->isApproved(), 403);
        abort_if($post->community === null, 404);
        abort_unless($post->community->canComment($request->user()), 403);

        $maxUploadKb = (int) config('images.comment_max_upload_kb', 5120);
        $allowedMimes = implode(',', config('images.allowed_mimes', ['jpeg', 'jpg', 'png', 'webp']));

        $data = $request->validate([
            'body'      => ['nullable', 'string', 'max:5000'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
            'image'     => ['nullable', 'file', 'image', "mimes:{$allowedMimes}", "max:{$maxUploadKb}"],
        ]);

        $body = trim((string) ($data['body'] ?? ''));
        $imageFile = $request->file('image');

        if ($imageFile !== null && ! ($post->community->allow_comment_images ?? true)) {
            return back()->withErrors(['image' => 'Comment images are disabled in this community.'])->withInput();
        }

        if ($body === '' && $imageFile === null) {
            return back()->withErrors(['body' => 'Write a comment or attach an image.'])->withInput();
        }

        // a reply must belong to a comment on the same post
        $parent = null;
        if (! empty($data['parent_id'])) {
            $parent = Comment::findOrFail($data['parent_id']);
            abort_unless($parent->post_id === $post->id, 422);
        }

        $moderation->assertAllowed(
            $body !== '' ? [$body] : [],
            $imageFile !== null ? [$imageFile] : [],
            $imageFile !== null ? 'image' : 'body',
            [
                'user_id' => $request->user()->id,
                'community_id' => $post->community_id,
                'content_type' => 'comment',
            ]
        );

        $stored = null;
        if ($imageFile !== null) {
            $stored = $commentImages->store($imageFile, 'image');
        }

        try {
            $comment = $post->comments()->create([
                'user_id'          => $request->user()->id,
                'parent_id'        => $data['parent_id'] ?? null,
                'body'             => $body !== '' ? $body : null,
                'image_path'       => $stored['path'] ?? null,
                'image_thumb_path' => $stored['thumb_path'] ?? null,
                'image_width'      => $stored['width'] ?? null,
                'image_height'     => $stored['height'] ?? null,
            ]);
        } catch (Throwable $e) {
            if ($stored !== null) {
                $commentImages->cleanupPaths([$stored['path'], $stored['thumb_path']]);
            }
            throw $e;
        }

        $notifications->commentCreated($comment, $post, $parent, $request->user());

        return back();
    }

    public function destroy(Request $request, Comment $comment, NotificationService $notifications, DeveloperAuditService $audit)
    {
        $user = $request->user();
        $community = $comment->post->community;
        abort_if($community === null, 404);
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
            Str::limit((string) ($comment->body ?: '[Image]'), 80),
            ['post_id' => $comment->post_id, 'author_id' => $comment->user_id]
        );

        $comment->delete(); // replies are deleted too (cascade in the migration)

        return back();
    }
}
