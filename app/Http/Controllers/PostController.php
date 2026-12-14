<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Community;
use App\Models\CommunityFlair;
use App\Models\Post;
use App\Services\CommunityPresenceService;
use App\Services\ContentModerationService;
use App\Services\DeveloperAuditService;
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

        $community->load(['rules', 'flairs']);
        $communityMetaById = $this->buildCommunityMetaMap(collect([$community]), $request->user());

        return view('posts.create', [
            'community' => $community,
            'joinedCommunities' => collect(),
            'otherCommunities' => collect(),
            'isGlobalCreate' => false,
            'communityMetaById' => $communityMetaById,
        ]);
    }

    public function createGlobal(Request $request)
    {
        $user = $request->user();
        $bannedIds = $user->isDeveloper() ? collect() : $user->communityBans()->active()->pluck('community_id');
        $joinedIds = $user->communities()->pluck('communities.id')
            ->merge(Community::where('creator_id', $user->id)->pluck('id'))
            ->unique()
            ->values();

        $joinedCommunities = $joinedIds->isNotEmpty()
            ? Community::whereIn('id', $joinedIds)
                ->when($bannedIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $bannedIds))
                ->with(['rules', 'flairs'])
                ->orderBy('name')
                ->get()
            : collect();

        $otherCommunities = Community::query()
            ->when(! $user->isDeveloper(), fn ($q) => $q->where('visibility', 'public'))
            ->when($joinedIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $joinedIds))
            ->when($bannedIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $bannedIds))
            ->with(['rules', 'flairs'])
            ->orderBy('name')
            ->get();

        $allEligible = $joinedCommunities->concat($otherCommunities);
        $requestedSlug = trim((string) $request->query('community', ''));
        $oldCommunityId = old('community_id');

        $selectedCommunity = null;
        if ($oldCommunityId !== null && $oldCommunityId !== '') {
            $selectedCommunity = $allEligible->firstWhere('id', (int) $oldCommunityId);
        } elseif ($requestedSlug !== '') {
            $selectedCommunity = $allEligible->first(
                fn (Community $c) => strcasecmp($c->slug, $requestedSlug) === 0
            );
        }

        $communityMetaById = $this->buildCommunityMetaMap($allEligible, $user);

        return view('posts.create', [
            'community' => $selectedCommunity,
            'joinedCommunities' => $joinedCommunities,
            'otherCommunities' => $otherCommunities,
            'isGlobalCreate' => true,
            'communityMetaById' => $communityMetaById,
        ]);
    }

    public function store(Request $request, Community $community, PostImageService $imageService, NotificationService $notifications, ContentModerationService $moderation)
    {
        return $this->storeForCommunity($request, $community, $imageService, $notifications, $moderation);
    }

    public function storeGlobal(Request $request, PostImageService $imageService, NotificationService $notifications, ContentModerationService $moderation)
    {
        $validated = $request->validate([
            'community_id' => ['required', 'integer', 'exists:communities,id'],
        ]);

        $community = Community::findOrFail((int) $validated['community_id']);

        return $this->storeForCommunity($request, $community, $imageService, $notifications, $moderation);
    }

    private function storeForCommunity(Request $request, Community $community, PostImageService $imageService, NotificationService $notifications, ContentModerationService $moderation)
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
            'flair_id' => ['nullable', 'integer'],
            'images' => ['nullable', 'array', "max:{$maxPerPost}"],
            'images.*' => ['file', 'image', "mimes:{$allowedMimes}", "max:{$maxUploadKb}"],
        ]);

        $usableFlairs = $community->usableFlairsFor($user);
        $flair = null;
        if (! empty($data['flair_id'])) {
            $flair = $community->flairs()->find((int) $data['flair_id']);
            if ($flair === null || ($flair->is_mod_only && ! $community->hasAnyModPermission($user))) {
                return back()->withErrors(['flair_id' => 'Selected flair is not available for this community.'])->withInput();
            }
        } elseif ($community->require_post_flair && $usableFlairs->isNotEmpty()) {
            return back()->withErrors(['flair_id' => 'Please select a post flair for this community.'])->withInput();
        }

        $files = $request->file('images', []);

        if (empty($data['body']) && empty($data['url']) && empty($files)) {
            return back()->withErrors(['body' => 'Add some text, a link, or at least one image.'])->withInput();
        }

        $moderation->assertAllowed(
            [$data['title'], $data['body'] ?? ''],
            $files,
            $files !== [] ? 'images' : 'body',
            [
                'user_id' => $user->id,
                'community_id' => $community->id,
                'content_type' => 'post',
            ]
        );

        $status = (! $community->require_post_approval || $community->bypassesPostApproval($user))
            ? 'approved'
            : 'pending';

        $post = DB::transaction(function () use ($user, $community, $data, $files, $imageService, $status, $flair) {
            $post = $community->posts()->create([
                'user_id' => $user->id,
                'flair_id' => $flair?->id,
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

        $post->load(['user', 'community', 'images', 'flair']);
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

        $canDeletePost = $community->canDeletePost($user, $post);
        $canDeleteComments = $user !== null && $community->hasPermission($user, 'delete_comments');
        $canApprovePosts = $user !== null && $community->hasPermission($user, 'approve_posts');
        $canComment = $post->isApproved() && $community->canComment($user);
        $canVote = $post->isApproved() && $community->canVote($user);
        $postVote = $votes->userVoteFor($user, $post);
        $commentVotes = $votes->userVotesFor($user, Comment::class, $comments->pluck('id')->all());
        $backLink = $this->resolveBackLink($request, $post);
        $rules = $community->rules()->get();
        $links = $community->links()->get();
        $staff = $community->staffHierarchy();
        $canEditFlair = $user !== null
            && ! $community->isBanned($user)
            && ($user->id === $post->user_id || $community->hasAnyModPermission($user));
        $editableFlairs = $canEditFlair ? $community->usableFlairsFor($user) : collect();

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
            'backLink',
            'rules',
            'links',
            'staff',
            'canEditFlair',
            'editableFlairs',
        ));
    }

    public function updateFlair(Request $request, Post $post)
    {
        $user = $request->user();
        $community = $post->community;
        $isMod = $community->hasAnyModPermission($user);

        abort_unless(
            ! $community->isBanned($user) && ($user->id === $post->user_id || $isMod),
            403
        );

        $data = $request->validate([
            'flair_id' => ['nullable', 'integer'],
        ]);

        $flair = null;
        if (! empty($data['flair_id'])) {
            $flair = $community->flairs()->find((int) $data['flair_id']);
            if ($flair === null || ($flair->is_mod_only && ! $isMod)) {
                return back()->withErrors(['flair_id' => 'Selected flair is not available.']);
            }
        } elseif ($community->require_post_flair && ! $isMod && $community->usableFlairsFor($user)->isNotEmpty()) {
            return back()->withErrors(['flair_id' => 'A post flair is required in this community.']);
        }

        $post->forceFill(['flair_id' => $flair?->id])->save();

        return back()->with('status', 'Post flair updated.');
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Community>  $communities
     * @return array<int, array<string, mixed>>
     */
    private function buildCommunityMetaMap($communities, $user): array
    {
        $map = [];
        foreach ($communities as $comm) {
            $isMod = $comm->hasAnyModPermission($user);
            $usableFlairs = $comm->flairs
                ->filter(fn (CommunityFlair $f) => $isMod || ! $f->is_mod_only)
                ->values()
                ->map(fn (CommunityFlair $f) => [
                    'id' => $f->id,
                    'name' => $f->name,
                    'color' => $f->color,
                    'is_mod_only' => (bool) $f->is_mod_only,
                    'badge_classes' => CommunityFlair::badgeClasses($f->color),
                ])
                ->all();

            $map[$comm->id] = [
                'id' => $comm->id,
                'name' => $comm->name,
                'description' => $comm->description,
                'require_post_approval' => (bool) $comm->require_post_approval,
                'require_post_flair' => (bool) $comm->require_post_flair,
                'flairs' => $usableFlairs,
                'rules' => $comm->rules->map(fn ($r) => [
                    'id' => $r->id,
                    'title' => $r->title,
                    'description' => $r->description,
                ])->values()->all(),
            ];
        }

        return $map;
    }

    /**
     * @return array{url: string, label: string}
     */
    private function resolveBackLink(Request $request, Post $post): array
    {
        $default = [
            'url' => route('communities.show', $post->community),
            'label' => 'Back to t/'.$post->community->name,
        ];

        $history = (array) $request->session()->get('post_back_links', []);
        $referer = trim((string) $request->headers->get('referer', ''));

        if ($referer === '') {
            return $default;
        }

        $parsed = parse_url($referer);
        if (! is_array($parsed)) {
            return $default;
        }

        if (isset($parsed['host']) && strcasecmp((string) $parsed['host'], $request->getHost()) !== 0) {
            return $default;
        }

        $rawPath = (string) ($parsed['path'] ?? '/');
        $path = $rawPath === '/' ? '/' : '/'.trim($rawPath, '/');
        $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?'.$parsed['query'] : '';
        $safeTarget = $path.$query;

        if ($path === "/posts/{$post->id}") {
            $saved = $history[$post->id] ?? null;

            return (is_array($saved) && isset($saved['url'], $saved['label'])) ? $saved : $default;
        }

        $resolved = $default;

        if ($path === '/' || $path === '/homepage') {
            $resolved = ['url' => $safeTarget, 'label' => 'Back to Home'];
        } elseif (preg_match('#^/t/([^/]+)$#', $path, $matches) === 1) {
            $slug = urldecode($matches[1]);
            $communityName = strcasecmp($slug, $post->community->slug) === 0
                ? $post->community->name
                : Community::whereRaw('LOWER(slug) = LOWER(?)', [$slug])->value('name');

            if ($communityName !== null) {
                $resolved = ['url' => $safeTarget, 'label' => 'Back to t/'.$communityName];
            }
        } elseif (preg_match('#^/u/([^/]+)$#', $path, $matches) === 1) {
            $username = ltrim(urldecode($matches[1]), '@');
            $resolved = ['url' => $safeTarget, 'label' => 'Back to @'.$username];
        } elseif ($path === '/search') {
            $resolved = ['url' => $safeTarget, 'label' => 'Back to Search'];
        } elseif ($path === '/notifications') {
            $resolved = ['url' => $safeTarget, 'label' => 'Back to Notifications'];
        } elseif ($path === '/communities') {
            $resolved = ['url' => $safeTarget, 'label' => 'Back to Communities'];
        } elseif ($path === '/dev') {
            $resolved = ['url' => $safeTarget, 'label' => 'Back to Dev Console'];
        }

        $history[$post->id] = $resolved;
        if (count($history) > 10) {
            $history = array_slice($history, -10, null, true);
        }
        $request->session()->put('post_back_links', $history);

        return $resolved;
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

    public function destroy(Request $request, Post $post, NotificationService $notifications, DeveloperAuditService $audit)
    {
        $user = $request->user();
        $community = $post->community;
        $wasRegular = $user->id === $post->user_id || $community->hasRegularPermission($user, 'delete_posts');

        abort_unless($community->canDeletePost($user, $post), 403);

        if ($user->id !== $post->user_id) {
            $notifications->postDeletedByMod($post, $user);
        }

        $audit->logIfSudo(
            $user,
            $community,
            $wasRegular,
            'sudo.post.deleted',
            'post',
            $post->id,
            $post->title,
            ['author_id' => $post->user_id]
        );

        $post->delete();

        return redirect()->route('communities.show', $community);
    }
}
