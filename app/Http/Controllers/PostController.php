<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Community;
use App\Models\Post;
use App\Services\CommunityPresenceService;
use App\Services\NotificationService;
use App\Services\PostImageService;
use App\Services\RecentActivityService;
use App\Services\VoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PostController extends Controller
{
    public function create(Request $request, Community $community)
    {
        abort_unless($community->canCreatePost($request->user()), 403);

        return view('posts.create', compact('community'));
    }

    public function store(Request $request, Community $community, PostImageService $imageService, NotificationService $notifications)
    {
        $user = $request->user();

        abort_unless($community->canCreatePost($user), 403);

        $maxPerPost = (int) config('images.max_per_post', 4);
        $maxUploadKb = (int) config('images.max_upload_kb', 5120);
        $allowedMimes = implode(',', config('images.allowed_mimes', ['jpeg', 'jpg', 'png', 'webp']));

        $data = $request->validate([
            'title' => ['required', 'string', 'max:300'],
            'body'  => ['nullable', 'string', 'max:10000'],
            'url'   => ['nullable', 'url', 'max:2048'],
            'images' => ['nullable', 'array', "max:{$maxPerPost}"],
            'images.*' => ['file', 'image', "mimes:{$allowedMimes}", "max:{$maxUploadKb}"],
        ]);

        $files = $request->file('images', []);

        if (empty($data['body']) && empty($data['url']) && empty($files)) {
            return back()->withErrors(['body' => 'Add some text, a link, or at least one image.'])->withInput();
        }

        $status = (! $community->require_post_approval || $community->bypassesPostApproval($user))
            ? 'approved'
            : 'pending';

        $post = DB::transaction(function () use ($user, $community, $data, $files, $imageService, $status) {
            $post = $community->posts()->create([
                'user_id' => $user->id,
                'title'   => $data['title'],
                'body'    => $data['body'] ?? null,
                'url'     => $data['url'] ?? null,
                'status'  => $status,
            ]);

            if ($files !== []) {
                $imageService->storeForPost($post, $files);
            }

            return $post;
        });

        $redirect = redirect()->route('posts.show', $post);

        if ($post->isPending()) {
            $notifications->pendingPostQueued($community, $post, $user);

            return $redirect->with('status', 'Your post is pending moderator approval.');
        }

        return $redirect;
    }

    public function show(Request $request, Post $post, RecentActivityService $recentActivity, CommunityPresenceService $presence, VoteService $votes)
    {
        $user = auth()->user();
        $community = $post->community;

        abort_unless($community->canViewContent($user), 403);

        if (! $post->isApproved()) {
            abort_unless(
                $user !== null && ($user->id === $post->user_id || $community->hasPermission($user, 'approve_posts')),
                403
            );
        }

        $post->load(['user', 'community', 'images']);
        $community->loadCount(['members', 'posts']);

        $recentActivity->recordCommunity($request, $community);
        if ($post->isApproved()) {
            $recentActivity->recordPost($request, $post);
        }
        $onlineCount = $presence->touch($request, $community);

        $isMember = $community->isMember($user);
        $isCreator = $community->isCreator($user);
        $isBanned = $community->isBanned($user);
        $joinRequest = ($user !== null && ! $isMember && $community->isPrivate())
            ? $community->joinRequests()->where('user_id', $user->id)->first()
            : null;
        $comments = $post->comments()
            ->with('user')
            ->orderBy('created_at')
            ->get();

        $byParent = $comments->groupBy('parent_id');

        $authorIds = $comments->pluck('user_id')->push($post->user_id)->all();
        $badgesByUser = $community->roleBadgesForUsers($authorIds);

        $canDeletePost = $user !== null
            && ($user->id === $post->user_id || $community->hasPermission($user, 'delete_posts'));
        $canDeleteComments = $user !== null && $community->hasPermission($user, 'delete_comments');
        $canApprovePosts = $user !== null && $community->hasPermission($user, 'approve_posts');
        $canComment = $post->isApproved() && $community->canComment($user);
        $canVote = $post->isApproved() && $community->canVote($user);
        $postVote = $votes->userVoteFor($user, $post);
        $commentVotes = $votes->userVotesFor($user, Comment::class, $comments->pluck('id')->all());

        return view('posts.show', compact(
            'post',
            'byParent',
            'badgesByUser',
            'canDeletePost',
            'canDeleteComments',
            'canApprovePosts',
            'canComment',
            'canVote',
            'postVote',
            'commentVotes',
            'onlineCount',
            'isMember',
            'isCreator',
            'isBanned',
            'joinRequest',
        ));
    }

    public function images(Request $request, Post $post): JsonResponse
    {
        $user = $request->user();
        $community = $post->community;

        abort_unless($community->canViewContent($user), 403);

        if (! $post->isApproved()) {
            abort_unless(
                $user !== null && ($user->id === $post->user_id || $community->hasPermission($user, 'approve_posts')),
                403
            );
        }

        $post->load('images');

        return response()->json([
            'title' => $post->title,
            'images' => $post->images->map(fn ($img) => [
                'url' => $img->url,
                'thumb_url' => $img->thumb_url,
                'width' => $img->width,
                'height' => $img->height,
                'alt' => $post->title,
            ])->values()->all(),
        ]);
    }

    public function destroy(Request $request, Post $post, NotificationService $notifications)
    {
        $user = $request->user();

        abort_unless(
            $user->id === $post->user_id || $post->community->hasPermission($user, 'delete_posts'),
            403
        );

        if ($user->id !== $post->user_id) {
            $notifications->postDeletedByMod($post, $user);
        }

        $community = $post->community;
        $post->delete();

        return redirect()->route('communities.show', $community);
    }
}
