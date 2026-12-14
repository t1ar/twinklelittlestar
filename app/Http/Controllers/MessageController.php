<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Models\UserBlock;
use App\Services\ContentModerationService;
use App\Services\MessageService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class MessageController extends Controller
{
    public function index(Request $request, MessageService $service): View
    {
        $user = $request->user();
        $initialConversationId = null;
        $deepLinkError = null;

        if ($request->filled('user')) {
            $rawUsername = preg_replace('/^(?:u\/|@)+/i', '', trim((string) $request->query('user'))) ?? '';
            $target = User::whereRaw('LOWER(username) = LOWER(?)', [$rawUsername])->first();
            if ($target === null) {
                $deepLinkError = 'User not found.';
            } else {
                try {
                    $conversation = $service->getOrCreateDirectConversation($user, $target);
                    $initialConversationId = $conversation->id;
                } catch (HttpException $e) {
                    $deepLinkError = $e->getMessage();
                }
            }
        } elseif ($request->filled('community')) {
            $community = Community::whereRaw('LOWER(slug) = LOWER(?)', [(string) $request->query('community')])->first();
            if ($community === null) {
                $deepLinkError = 'Community not found.';
            } elseif (! $community->chat_enabled) {
                $deepLinkError = 'Community chat is currently disabled.';
            } elseif (! $community->canAccessChat($user)) {
                $deepLinkError = 'Join t/'.$community->name.' to participate in the community chat.';
            } else {
                $conversation = $service->getOrCreateCommunityConversation($community);
                $initialConversationId = $conversation->id;
            }
        } elseif ($request->filled('conversation')) {
            $conv = Conversation::find((int) $request->query('conversation'));
            if ($conv !== null && $service->canAccessConversation($user, $conv)) {
                $initialConversationId = $conv->id;
            }
        }

        $listing = $service->listConversationsFor($user);

        return view('messages.index', [
            'initialConversations' => $listing['conversations'],
            'initialUnreadCount' => $listing['total_unread'],
            'initialConversationId' => $initialConversationId,
            'deepLinkError' => $deepLinkError,
        ]);
    }

    public function summary(Request $request, MessageService $service): JsonResponse
    {
        $listing = $service->listConversationsFor($request->user());

        return response()->json([
            'unread_count' => $listing['total_unread'],
            'conversations' => $listing['conversations'],
        ]);
    }

    public function conversations(Request $request, MessageService $service): JsonResponse
    {
        $listing = $service->listConversationsFor($request->user());

        return response()->json([
            'unread_count' => $listing['total_unread'],
            'conversations' => $listing['conversations'],
        ]);
    }

    public function searchUsers(Request $request): JsonResponse
    {
        $viewer = $request->user();
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json(['users' => []]);
        }

        $blockedIds = UserBlock::where('blocker_id', $viewer->id)->pluck('blocked_id');
        $blockedByIds = UserBlock::where('blocked_id', $viewer->id)->pluck('blocker_id');
        $excludedIds = $blockedIds->merge($blockedByIds)->push($viewer->id)->unique()->values();

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
        $pattern = '%'.$escaped.'%';

        $users = User::query()
            ->whereNotIn('id', $excludedIds)
            ->where(function ($query): void {
                $query->whereNull('site_banned_at')
                    ->orWhere(function ($expired): void {
                        $expired->whereNotNull('site_ban_expires_at')
                            ->where('site_ban_expires_at', '<', now());
                    });
            })
            ->where(function ($query) use ($pattern): void {
                $query->where('username', 'ILIKE', $pattern)
                    ->orWhere('name', 'ILIKE', $pattern);
            })
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'username', 'avatar', 'allow_dms']);

        return response()->json([
            'users' => $users->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'avatar_url' => $u->avatar_url,
                'initials' => $u->initials,
                'allow_dms' => (bool) ($u->allow_dms ?? true),
            ])->values()->all(),
        ]);
    }

    public function startDirect(Request $request, User $user, MessageService $service): JsonResponse|RedirectResponse
    {
        try {
            $conversation = $service->getOrCreateDirectConversation($request->user(), $user);
        } catch (HttpException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
            }

            return back()->withErrors(['message' => $e->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'conversation' => $service->formatConversation($conversation, $request->user()),
            ]);
        }

        return redirect()->route('messages.index', ['conversation' => $conversation->id]);
    }

    public function openCommunity(Request $request, Community $community, MessageService $service): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (! $community->chat_enabled) {
            $msg = 'Community chat is currently disabled by administrators.';

            return $request->expectsJson()
                ? response()->json(['message' => $msg], 403)
                : back()->withErrors(['message' => $msg]);
        }

        if (! $community->canAccessChat($user)) {
            $msg = $community->isBanned($user)
                ? 'You are banned from this community.'
                : 'Join this community to participate in the chat.';

            return $request->expectsJson()
                ? response()->json(['message' => $msg], 403)
                : back()->withErrors(['message' => $msg]);
        }

        $conversation = $service->getOrCreateCommunityConversation($community);

        if ($request->expectsJson()) {
            return response()->json([
                'conversation' => $service->formatConversation($conversation, $user),
            ]);
        }

        return redirect()->route('messages.index', ['conversation' => $conversation->id]);
    }

    public function messages(Request $request, Conversation $conversation, MessageService $service): JsonResponse
    {
        $user = $request->user();
        abort_unless($service->canAccessConversation($user, $conversation), 403);

        $serverTime = now()->toIso8601String();
        $badgesByUser = null;

        if ($request->filled('after_id')) {
            $afterId = (int) $request->query('after_id');
            $newMessages = $conversation->messages()
                ->where('id', '>', $afterId)
                ->with('user')
                ->orderBy('id')
                ->limit(100)
                ->get();

            if ($conversation->isCommunity() && $conversation->community !== null && $newMessages->isNotEmpty()) {
                $badgesByUser = $conversation->community->roleBadgesForUsers(
                    $newMessages->pluck('user_id')->filter()->all()
                );
            }

            $deletedQuery = $conversation->messages()
                ->where('id', '<=', $afterId)
                ->whereNotNull('deleted_at');

            if ($request->filled('since')) {
                try {
                    $since = Carbon::parse((string) $request->query('since'))->subSeconds(2);
                    $deletedQuery->where('deleted_at', '>=', $since);
                } catch (\Throwable) {
                    // Ignore malformed since timestamp and return all deleted in range
                }
            }

            $deletedUpdates = $deletedQuery
                ->get(['id', 'deleted_by_mod'])
                ->map(fn (Message $m) => [
                    'id' => $m->id,
                    'deleted_by_mod' => (bool) $m->deleted_by_mod,
                    'placeholder' => $m->displayPlaceholder(),
                ])
                ->values()
                ->all();

            if ($newMessages->isNotEmpty()) {
                $service->markRead($user, $conversation);
            }

            return response()->json([
                'messages' => $newMessages
                    ->map(fn (Message $m) => $service->formatMessage($m, $user, $conversation, $badgesByUser))
                    ->values()
                    ->all(),
                'deleted_updates' => $deletedUpdates,
                'send_status' => $service->sendStatus($user, $conversation),
                'server_time' => $serverTime,
            ]);
        }

        $beforeId = $request->filled('before_id') ? (int) $request->query('before_id') : null;

        $query = $conversation->messages()
            ->with('user')
            ->orderByDesc('id');

        if ($beforeId !== null) {
            $query->where('id', '<', $beforeId);
        }

        $rows = $query->limit(51)->get();
        $hasMore = $rows->count() > 50;
        $messages = $rows->take(50)->reverse()->values();

        if ($conversation->isCommunity() && $conversation->community !== null && $messages->isNotEmpty()) {
            $badgesByUser = $conversation->community->roleBadgesForUsers(
                $messages->pluck('user_id')->filter()->all()
            );
        }

        if ($beforeId === null) {
            $service->markRead($user, $conversation);
        }

        return response()->json([
            'conversation' => $service->formatConversation($conversation, $user, 0),
            'messages' => $messages
                ->map(fn (Message $m) => $service->formatMessage($m, $user, $conversation, $badgesByUser))
                ->values()
                ->all(),
            'has_more' => $hasMore,
            'send_status' => $service->sendStatus($user, $conversation),
            'can_moderate' => $conversation->isCommunity() && $conversation->community !== null
                ? $conversation->community->hasPermission($user, 'delete_comments')
                : false,
            'unread_count' => $service->totalUnreadCountFor($user),
            'server_time' => $serverTime,
        ]);
    }

    public function store(
        Request $request,
        Conversation $conversation,
        MessageService $service,
        ContentModerationService $moderation
    ): JsonResponse {
        $user = $request->user();
        abort_unless($service->canAccessConversation($user, $conversation), 403);

        $status = $service->sendStatus($user, $conversation);
        if (! $status['allowed']) {
            return response()->json(['message' => $status['reason']], 403);
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $body = trim($validated['body']);
        if ($body === '') {
            return response()->json([
                'message' => 'Message cannot be empty.',
                'errors' => ['body' => ['Message cannot be empty.']],
            ], 422);
        }

        $moderation->assertAllowed(
            [$body],
            [],
            'body',
            [
                'user_id' => $user->id,
                'community_id' => $conversation->community_id,
                'content_type' => 'message',
            ]
        );

        $message = DB::transaction(function () use ($conversation, $user, $body, $service): Message {
            $created = $conversation->messages()->create([
                'user_id' => $user->id,
                'body' => $body,
            ]);

            $conversation->forceFill(['last_message_at' => $created->created_at])->save();
            $service->markRead($user, $conversation);

            return $created->load('user');
        });

        $badgesByUser = null;
        if ($conversation->isCommunity() && $conversation->community !== null) {
            $badgesByUser = $conversation->community->roleBadgesForUsers([$user->id]);
        }

        return response()->json([
            'message' => $service->formatMessage($message, $user, $conversation, $badgesByUser),
            'server_time' => now()->toIso8601String(),
        ], 201);
    }

    public function markRead(Request $request, Conversation $conversation, MessageService $service): JsonResponse
    {
        $user = $request->user();
        abort_unless($service->canAccessConversation($user, $conversation), 403);

        $service->markRead($user, $conversation);

        return response()->json([
            'unread_count' => $service->totalUnreadCountFor($user),
        ]);
    }

    public function destroy(Request $request, Message $message, MessageService $service): JsonResponse
    {
        $user = $request->user();
        $conversation = $message->conversation;
        abort_unless($conversation !== null && $service->canAccessConversation($user, $conversation), 403);

        $message->loadMissing('user');

        if ($message->isDeleted()) {
            return response()->json([
                'message' => $service->formatMessage($message, $user, $conversation),
            ]);
        }

        abort_unless($service->canDeleteMessage($user, $message, $conversation), 403);

        $byMod = $message->user_id !== $user->id && $conversation->isCommunity();

        $message->forceFill([
            'body' => '',
            'deleted_at' => now(),
            'deleted_by_id' => $user->id,
            'deleted_by_mod' => $byMod,
        ])->save();

        return response()->json([
            'message' => $service->formatMessage($message, $user, $conversation),
        ]);
    }
}
