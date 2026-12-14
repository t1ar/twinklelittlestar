<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Community;
use App\Models\CommunityFlair;
use App\Models\Post;
use App\Models\TierListTier;
use App\Services\CommunityPresenceService;
use App\Services\ContentModerationService;
use App\Services\DeveloperAuditService;
use App\Services\NotificationService;
use App\Services\PollService;
use App\Services\PostImageService;
use App\Services\RecentActivityService;
use App\Services\TierListImageService;
use App\Services\TierListService;
use App\Services\VoteService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PostController extends Controller
{
    public function create(Request $request, Community $community, TierListService $tierLists)
    {
        abort_unless($community->canCreatePost($request->user()), 403);

        $community->load(['rules', 'flairs']);
        $communityMetaById = $this->buildCommunityMetaMap(collect([$community]), $request->user());
        $remixSeed = $this->resolveRemixSeed($request, $tierLists);

        return view('posts.create', [
            'community' => $community,
            'joinedCommunities' => collect(),
            'otherCommunities' => collect(),
            'isGlobalCreate' => false,
            'communityMetaById' => $communityMetaById,
            'remixSeed' => $remixSeed,
            'tierColors' => TierListTier::COLORS,
            'defaultTiers' => TierListTier::DEFAULT_TIERS,
            'tierlistLimits' => $this->tierlistLimits(),
        ]);
    }

    public function createGlobal(Request $request, TierListService $tierLists)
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
        $remixSeed = $this->resolveRemixSeed($request, $tierLists);

        $selectedCommunity = null;
        if ($oldCommunityId !== null && $oldCommunityId !== '') {
            $selectedCommunity = $allEligible->firstWhere('id', (int) $oldCommunityId);
        } elseif ($requestedSlug !== '') {
            $selectedCommunity = $allEligible->first(
                fn (Community $c) => strcasecmp($c->slug, $requestedSlug) === 0
            );
        } elseif ($remixSeed !== null && isset($remixSeed['source_community_id'])) {
            $candidate = $allEligible->firstWhere('id', (int) $remixSeed['source_community_id']);
            if ($candidate !== null && ($candidate->allow_tierlists ?? true)) {
                $selectedCommunity = $candidate;
            }
        }

        $communityMetaById = $this->buildCommunityMetaMap($allEligible, $user);

        return view('posts.create', [
            'community' => $selectedCommunity,
            'joinedCommunities' => $joinedCommunities,
            'otherCommunities' => $otherCommunities,
            'isGlobalCreate' => true,
            'communityMetaById' => $communityMetaById,
            'remixSeed' => $remixSeed,
            'tierColors' => TierListTier::COLORS,
            'defaultTiers' => TierListTier::DEFAULT_TIERS,
            'tierlistLimits' => $this->tierlistLimits(),
        ]);
    }

    public function store(
        Request $request,
        Community $community,
        PostImageService $imageService,
        NotificationService $notifications,
        ContentModerationService $moderation,
        TierListService $tierListService,
        TierListImageService $tierListImageService,
    ) {
        return $this->storeForCommunity($request, $community, $imageService, $notifications, $moderation, $tierListService, $tierListImageService);
    }

    public function storeGlobal(
        Request $request,
        PostImageService $imageService,
        NotificationService $notifications,
        ContentModerationService $moderation,
        TierListService $tierListService,
        TierListImageService $tierListImageService,
    ) {
        $validated = $request->validate([
            'community_id' => ['required', 'integer', Rule::exists('communities', 'id')->whereNull('deleted_at')],
        ]);

        $community = Community::findOrFail((int) $validated['community_id']);

        return $this->storeForCommunity($request, $community, $imageService, $notifications, $moderation, $tierListService, $tierListImageService);
    }

    private function storeForCommunity(
        Request $request,
        Community $community,
        PostImageService $imageService,
        NotificationService $notifications,
        ContentModerationService $moderation,
        TierListService $tierListService,
        TierListImageService $tierListImageService,
    ) {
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

        $includePoll = $request->boolean('include_poll');
        $includeTierlist = $request->boolean('include_tierlist');

        if ($includePoll && ! ($community->allow_polls ?? true)) {
            return back()->withErrors(['poll' => 'Polls are disabled in this community.'])->withInput();
        }

        if ($includeTierlist && ! ($community->allow_tierlists ?? true)) {
            return back()->withErrors(['tierlist' => 'Tier lists are disabled in this community.'])->withInput();
        }

        $pollData = $includePoll ? $this->validatePollData($request) : null;
        $tierlistParsed = $includeTierlist ? $tierListService->validateAndParsePayload($request, $user) : null;

        $files = $request->file('images', []);

        if (empty($data['body']) && empty($data['url']) && empty($files) && ! $includePoll && ! $includeTierlist) {
            return back()->withErrors(['body' => 'Add some text, a link, images, a poll, or a tier list.'])->withInput();
        }

        $moderationTexts = [$data['title'], $data['body'] ?? ''];
        if ($pollData !== null) {
            if ($pollData['question'] !== null) {
                $moderationTexts[] = $pollData['question'];
            }
            foreach ($pollData['options'] as $optLabel) {
                $moderationTexts[] = $optLabel;
            }
        }
        if ($tierlistParsed !== null) {
            $moderationTexts = array_merge($moderationTexts, $tierlistParsed['moderation_texts']);
        }

        $moderationFiles = array_merge($files, $tierlistParsed['moderation_files'] ?? []);
        $errorField = $files !== [] ? 'images' : ($includeTierlist ? 'tierlist' : ($includePoll ? 'poll' : 'body'));

        $moderation->assertAllowed(
            $moderationTexts,
            $moderationFiles,
            $errorField,
            [
                'user_id' => $user->id,
                'community_id' => $community->id,
                'content_type' => 'post',
            ]
        );

        $status = (! $community->require_post_approval || $community->bypassesPostApproval($user))
            ? 'approved'
            : 'pending';

        $post = DB::transaction(function () use (
            $user,
            $community,
            $data,
            $files,
            $imageService,
            $status,
            $flair,
            $pollData,
            $tierlistParsed,
            $tierListService,
            $tierListImageService,
        ) {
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

            if ($pollData !== null) {
                $poll = $post->poll()->create([
                    'question' => $pollData['question'],
                    'allow_multiple' => $pollData['allow_multiple'],
                    'closes_at' => $pollData['closes_at'],
                ]);

                foreach ($pollData['options'] as $pos => $optLabel) {
                    $poll->options()->create([
                        'label' => $optLabel,
                        'position' => $pos,
                    ]);
                }
            }

            if ($tierlistParsed !== null) {
                $tierListService->createForPost($post, $tierlistParsed, $tierListImageService);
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

    public function show(Request $request, Post $post, RecentActivityService $recentActivity, CommunityPresenceService $presence, VoteService $votes, PollService $polls)
    {
        $user = auth()->user();
        $community = $post->community;
        abort_if($community === null, 404);

        abort_unless($community->canViewContent($user), 403);

        if (! $post->isApproved()) {
            abort_unless(
                $user !== null && ($user->id === $post->user_id || $community->hasPermission($user, 'approve_posts')),
                403
            );
        }

        $post->load([
            'user',
            'community',
            'images',
            'flair',
            'poll.options',
            'tierList.tiers',
            'tierList.items',
            'tierList.remixedFromPost.community',
        ]);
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

        $canEditPost = $community->canEditPost($user, $post);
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
        $pollData = $post->poll ? $polls->present($post->poll, $user) : null;
        $allowCommentImages = (bool) ($community->allow_comment_images ?? true);
        $remixUrl = null;
        if ($post->tierList !== null && $post->isApproved() && $user !== null) {
            $remixUrl = (($community->allow_tierlists ?? true) && $community->canCreatePost($user))
                ? route('posts.create', ['community' => $community, 'remix' => $post->id])
                : route('posts.create.global', ['remix' => $post->id]);
        }

        return view('posts.show', compact(
            'post',
            'byParent',
            'badgesByUser',
            'canEditPost',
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
            'pollData',
            'allowCommentImages',
            'remixUrl',
        ));
    }

    public function edit(Request $request, Post $post)
    {
        $user = $request->user();
        $community = $post->community;
        abort_if($community === null, 404);
        abort_unless($community->canEditPost($user, $post), 403);

        $post->load(['images', 'flair', 'poll', 'tierList', 'community.rules', 'community.flairs']);
        $usableFlairs = $community->usableFlairsFor($user);
        $maxImages = (int) config('images.max_per_post', 4);
        $willRequireReapproval = $community->require_post_approval && ! $community->bypassesPostApproval($user);

        return view('posts.edit', compact(
            'post',
            'community',
            'usableFlairs',
            'maxImages',
            'willRequireReapproval',
        ));
    }

    public function update(
        Request $request,
        Post $post,
        PostImageService $imageService,
        NotificationService $notifications,
        ContentModerationService $moderation,
    ) {
        $user = $request->user();
        $community = $post->community;
        abort_if($community === null, 404);
        abort_unless($community->canEditPost($user, $post), 403);

        $maxPerPost = (int) config('images.max_per_post', 4);
        $maxUploadKb = (int) config('images.max_upload_kb', 5120);
        $allowedMimes = implode(',', config('images.allowed_mimes', ['jpeg', 'jpg', 'png', 'webp']));

        $data = $request->validate([
            'title' => ['required', 'string', 'max:300'],
            'body' => ['nullable', 'string', 'max:10000'],
            'url' => ['nullable', 'url', 'max:2048'],
            'flair_id' => ['nullable', 'integer'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'images' => ['nullable', 'array', "max:{$maxPerPost}"],
            'images.*' => ['file', 'image', "mimes:{$allowedMimes}", "max:{$maxUploadKb}"],
        ]);

        $isMod = $community->hasAnyModPermission($user);
        $usableFlairs = $community->usableFlairsFor($user);
        $flair = null;
        if (! empty($data['flair_id'])) {
            $flair = $community->flairs()->find((int) $data['flair_id']);
            if ($flair === null || ($flair->is_mod_only && ! $isMod)) {
                return back()->withErrors(['flair_id' => 'Selected flair is not available for this community.'])->withInput();
            }
        } elseif ($community->require_post_flair && ! $isMod && $usableFlairs->isNotEmpty()) {
            return back()->withErrors(['flair_id' => 'Please select a post flair for this community.'])->withInput();
        }

        $existingImages = $post->images()->get();
        $removeIds = array_map('intval', (array) $request->input('remove_images', []));
        $imagesToRemove = $existingImages->whereIn('id', $removeIds)->values();
        $keptImages = $existingImages->whereNotIn('id', $removeIds)->values();
        $newFiles = $request->file('images', []);

        if (($keptImages->count() + count($newFiles)) > $maxPerPost) {
            return back()->withErrors([
                'images' => "A post can have at most {$maxPerPost} images total.",
            ])->withInput();
        }

        $hasPoll = $post->poll()->exists();
        $hasTierList = $post->tierList()->exists();

        if (empty($data['body']) && empty($data['url']) && ($keptImages->count() + count($newFiles)) === 0 && ! $hasPoll && ! $hasTierList) {
            return back()->withErrors([
                'body' => 'Add some text, a link, images, a poll, or a tier list.',
            ])->withInput();
        }

        $moderation->assertAllowed(
            [$data['title'], $data['body'] ?? ''],
            $newFiles,
            $newFiles !== [] ? 'images' : 'body',
            [
                'user_id' => $user->id,
                'community_id' => $community->id,
                'content_type' => 'post',
            ]
        );

        $bypassesApproval = $community->bypassesPostApproval($user);
        $wasRejected = $post->isRejected();
        $wasPending = $post->isPending();

        if ($bypassesApproval) {
            $newStatus = 'approved';
        } elseif ($community->require_post_approval || $wasRejected || $wasPending) {
            $newStatus = 'pending';
        } else {
            $newStatus = 'approved';
        }

        $enteredPendingQueue = $newStatus === 'pending' && ! $wasPending;

        DB::transaction(function () use (
            $post,
            $data,
            $flair,
            $newStatus,
            $wasRejected,
            $keptImages,
            $imagesToRemove,
            $newFiles,
            $imageService,
        ): void {
            $updateAttributes = [
                'title' => $data['title'],
                'body' => $data['body'] ?? null,
                'url' => $data['url'] ?? null,
                'flair_id' => $flair?->id,
                'edited_at' => now(),
            ];

            if ($newStatus === 'pending' || $wasRejected) {
                $updateAttributes['status'] = $newStatus;
                $updateAttributes['reviewed_by'] = null;
                $updateAttributes['reviewed_at'] = null;
                $updateAttributes['rejection_reason'] = null;
            }

            $post->forceFill($updateAttributes)->save();

            if ($imagesToRemove->isNotEmpty()) {
                $post->images()->whereIn('id', $imagesToRemove->pluck('id')->all())->delete();
            }

            foreach ($keptImages as $pos => $keptImage) {
                if ((int) $keptImage->position !== $pos) {
                    $keptImage->forceFill(['position' => $pos])->save();
                }
            }

            if ($newFiles !== []) {
                $imageService->storeForPost($post, $newFiles, $keptImages->count());
            }
        });

        if ($imagesToRemove->isNotEmpty()) {
            $paths = $imagesToRemove
                ->flatMap(fn ($img) => [$img->path, $img->thumb_path])
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($paths !== []) {
                \Illuminate\Support\Facades\Storage::disk(config('images.disk', 'public'))->delete($paths);
            }
        }

        if ($enteredPendingQueue) {
            $notifications->pendingPostQueued($community, $post, $user);

            return redirect()
                ->route('posts.show', $post)
                ->with('status', 'Your edited post has been submitted for moderator approval.');
        }

        return redirect()
            ->route('posts.show', $post)
            ->with('status', 'Post updated.');
    }

    public function updateFlair(Request $request, Post $post)
    {
        $user = $request->user();
        $community = $post->community;
        abort_if($community === null, 404);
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
                'allow_polls' => (bool) ($comm->allow_polls ?? true),
                'allow_tierlists' => (bool) ($comm->allow_tierlists ?? true),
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
            $username = preg_replace('/^(?:u\/|@)+/i', '', urldecode($matches[1])) ?? urldecode($matches[1]);
            $resolved = ['url' => $safeTarget, 'label' => 'Back to u/'.$username];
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
        abort_if($community === null, 404);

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
        abort_if($community === null, 404);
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

    /**
     * @return array{question: ?string, allow_multiple: bool, closes_at: ?Carbon, options: array<int, string>}
     */
    private function validatePollData(Request $request): array
    {
        $rawOptions = $request->input('poll_options', []);
        if (! is_array($rawOptions)) {
            $rawOptions = [];
        }

        $trimmedOptions = array_values(array_filter(
            array_map(fn ($v) => trim((string) $v), $rawOptions),
            fn (string $v) => $v !== ''
        ));

        if (count($trimmedOptions) < 2) {
            throw ValidationException::withMessages([
                'poll_options' => 'A poll must have at least 2 non-empty options.',
            ]);
        }

        if (count($trimmedOptions) > 10) {
            throw ValidationException::withMessages([
                'poll_options' => 'A poll may have at most 10 options.',
            ]);
        }

        foreach ($trimmedOptions as $opt) {
            if (mb_strlen($opt) > 120) {
                throw ValidationException::withMessages([
                    'poll_options' => 'Each poll option may not exceed 120 characters.',
                ]);
            }
        }

        $validated = $request->validate([
            'poll_question' => ['nullable', 'string', 'max:300'],
            'poll_allow_multiple' => ['nullable', 'boolean'],
            'poll_duration' => ['nullable', 'in:none,1d,3d,7d,custom'],
            'poll_closes_at' => ['nullable', 'date'],
            'poll_timezone' => ['nullable', 'string', 'max:64'],
        ]);

        $question = isset($validated['poll_question']) ? trim((string) $validated['poll_question']) : '';
        $duration = (string) ($validated['poll_duration'] ?? 'none');
        $closesAt = match ($duration) {
            '1d' => now()->addDay(),
            '3d' => now()->addDays(3),
            '7d' => now()->addDays(7),
            'custom' => null,
            default => null,
        };

        if ($duration === 'custom') {
            $rawCustom = $validated['poll_closes_at'] ?? null;
            if (empty($rawCustom)) {
                throw ValidationException::withMessages([
                    'poll_closes_at' => 'Please choose a custom closing date and time.',
                ]);
            }

            $tz = $validated['poll_timezone'] ?? null;
            if (! is_string($tz) || ! in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
                $tz = config('app.timezone', 'UTC');
            }

            $parsed = Carbon::parse((string) $rawCustom, $tz)->utc();
            if ($parsed->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages([
                    'poll_closes_at' => 'Custom closing date must be in the future.',
                ]);
            }

            if ($parsed->greaterThan(now()->addYear())) {
                throw ValidationException::withMessages([
                    'poll_closes_at' => 'Custom closing date cannot be more than 1 year from now.',
                ]);
            }

            $closesAt = $parsed;
        }

        return [
            'question' => $question !== '' ? $question : null,
            'allow_multiple' => $request->boolean('poll_allow_multiple'),
            'closes_at' => $closesAt,
            'options' => $trimmedOptions,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveRemixSeed(Request $request, TierListService $tierLists): ?array
    {
        $remixId = $request->query('remix');
        if ($remixId === null || $remixId === '') {
            return null;
        }

        $sourcePost = Post::query()
            ->with(['community', 'tierList.tiers', 'tierList.items'])
            ->find((int) $remixId);

        if ($sourcePost === null
            || ! $sourcePost->isApproved()
            || $sourcePost->tierList === null
            || $sourcePost->community === null
            || ! $sourcePost->community->canViewContent($request->user())
        ) {
            return null;
        }

        $seed = $tierLists->buildRemixSeed($sourcePost);
        $seed['source_community_id'] = $sourcePost->community_id;

        return $seed;
    }

    /**
     * @return array<string, int>
     */
    private function tierlistLimits(): array
    {
        return [
            'minTiers' => (int) config('images.tierlist_min_tiers', 2),
            'maxTiers' => (int) config('images.tierlist_max_tiers', 10),
            'maxItems' => (int) config('images.tierlist_max_items', 30),
            'maxImages' => (int) config('images.tierlist_max_images', 20),
            'maxUploadKb' => (int) config('images.tierlist_max_upload_kb', 3072),
            'tileEdge' => (int) config('images.tierlist_tile_edge', 240),
        ];
    }
}
