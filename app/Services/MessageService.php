<?php

namespace App\Services;

use App\Models\Community;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class MessageService
{
    public function getOrCreateDirectConversation(User $sender, User $recipient): Conversation
    {
        if ($sender->id === $recipient->id) {
            throw new HttpException(422, 'You cannot start a direct message with yourself.');
        }

        if ($recipient->isSiteBanned()) {
            throw new HttpException(403, 'This user is unavailable.');
        }

        if (UserBlock::hasBlocked($sender->id, $recipient->id)) {
            throw new HttpException(403, 'You have blocked this user. Unblock them to send messages.');
        }

        if (UserBlock::hasBlocked($recipient->id, $sender->id)) {
            throw new HttpException(403, 'You cannot message this user.');
        }

        $directKey = Conversation::directKeyFor($sender->id, $recipient->id);
        $existing = Conversation::where('direct_key', $directKey)->first();

        if ($existing !== null) {
            $this->ensureDirectParticipants($existing, $sender->id, $recipient->id);

            return $existing;
        }

        if (! ($recipient->allow_dms ?? true)) {
            throw new HttpException(403, 'This user is not accepting direct messages.');
        }

        try {
            return DB::transaction(function () use ($directKey, $sender, $recipient): Conversation {
                $conversation = Conversation::firstOrCreate(
                    ['direct_key' => $directKey],
                    ['type' => Conversation::TYPE_DIRECT],
                );

                $this->ensureDirectParticipants($conversation, $sender->id, $recipient->id);

                return $conversation;
            });
        } catch (QueryException) {
            $conversation = Conversation::where('direct_key', $directKey)->firstOrFail();
            $this->ensureDirectParticipants($conversation, $sender->id, $recipient->id);

            return $conversation;
        }
    }

    public function getOrCreateCommunityConversation(Community $community): Conversation
    {
        try {
            return Conversation::firstOrCreate(
                ['community_id' => $community->id],
                ['type' => Conversation::TYPE_COMMUNITY],
            );
        } catch (QueryException) {
            return Conversation::where('community_id', $community->id)->firstOrFail();
        }
    }

    public function canAccessConversation(User $user, Conversation $conversation): bool
    {
        if ($conversation->isDirect()) {
            return $conversation->participants()
                ->where('user_id', $user->id)
                ->exists();
        }

        $community = $conversation->community;
        if ($community === null) {
            return false;
        }

        if ($user->isDeveloper()) {
            return true;
        }

        return ($community->isMember($user) || $community->isCreator($user))
            && ! $community->isBanned($user);
    }

    /**
     * @return array{allowed: bool, reason: ?string}
     */
    public function sendStatus(User $user, Conversation $conversation): array
    {
        if ($conversation->isDirect()) {
            $isParticipant = $conversation->participants()->where('user_id', $user->id)->exists();
            if (! $isParticipant) {
                return ['allowed' => false, 'reason' => 'You are not part of this conversation.'];
            }

            $other = $conversation->participants()
                ->where('user_id', '!=', $user->id)
                ->with('user')
                ->first()?->user;

            if ($other === null || $other->isSiteBanned()) {
                return ['allowed' => false, 'reason' => 'This user is unavailable.'];
            }

            if (UserBlock::hasBlocked($user->id, $other->id)) {
                return ['allowed' => false, 'reason' => 'You have blocked this user. Unblock them to send messages.'];
            }

            if (UserBlock::hasBlocked($other->id, $user->id)) {
                return ['allowed' => false, 'reason' => 'You cannot message this user.'];
            }

            if (! ($other->allow_dms ?? true)) {
                return ['allowed' => false, 'reason' => 'This user has disabled direct messages.'];
            }

            return ['allowed' => true, 'reason' => null];
        }

        $community = $conversation->community;
        if ($community === null) {
            return ['allowed' => false, 'reason' => 'Community not found.'];
        }

        if (! $community->chat_enabled) {
            return ['allowed' => false, 'reason' => 'Community chat is currently disabled by administrators.'];
        }

        if ($community->isBanned($user)) {
            return ['allowed' => false, 'reason' => 'You are banned from this community.'];
        }

        if (! ($community->isMember($user) || $community->isCreator($user) || $user->isDeveloper())) {
            return ['allowed' => false, 'reason' => 'Join this community to participate in the chat.'];
        }

        return ['allowed' => true, 'reason' => null];
    }

    public function canDeleteMessage(User $user, Message $message, Conversation $conversation): bool
    {
        if ($message->isDeleted()) {
            return false;
        }

        if ($message->user_id === $user->id) {
            return true;
        }

        if ($conversation->isCommunity() && $conversation->community !== null) {
            return $conversation->community->hasPermission($user, 'delete_comments');
        }

        return false;
    }

    /**
     * @return array{conversations: array<int, array<string, mixed>>, total_unread: int}
     */
    public function listConversationsFor(User $user): array
    {
        $directConversations = Conversation::query()
            ->where('type', Conversation::TYPE_DIRECT)
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->with(['participants.user', 'latestMessage.user'])
            ->get();

        $bannedCommunityIds = $user->communityBans()
            ->active()
            ->pluck('community_id')
            ->all();

        $memberRows = DB::table('community_user')
            ->where('user_id', $user->id)
            ->get(['community_id', 'created_at'])
            ->keyBy('community_id');

        $createdCommunityIds = Community::where('creator_id', $user->id)
            ->pluck('id');

        $accessibleCommunityIds = $memberRows->keys()
            ->merge($createdCommunityIds)
            ->unique()
            ->reject(fn ($id) => in_array((int) $id, $bannedCommunityIds, true))
            ->values();

        $chatEnabledCommunities = $accessibleCommunityIds->isNotEmpty()
            ? Community::whereIn('id', $accessibleCommunityIds)
                ->where('chat_enabled', true)
                ->get()
            : collect();

        foreach ($chatEnabledCommunities as $community) {
            $this->getOrCreateCommunityConversation($community);
        }

        $communityConversations = $chatEnabledCommunities->isNotEmpty()
            ? Conversation::query()
                ->where('type', Conversation::TYPE_COMMUNITY)
                ->whereIn('community_id', $chatEnabledCommunities->pluck('id'))
                ->with(['community', 'latestMessage.user'])
                ->get()
            : collect();

        $allConversations = $directConversations->concat($communityConversations);

        $unreadByConversation = $this->computeUnreadCounts($user, $allConversations, $memberRows);

        $blockedIds = UserBlock::where('blocker_id', $user->id)
            ->pluck('blocked_id')
            ->flip()
            ->all();
        $blockedByIds = UserBlock::where('blocked_id', $user->id)
            ->pluck('blocker_id')
            ->flip()
            ->all();

        $blockMap = [
            'blocked' => $blockedIds,
            'blocked_by' => $blockedByIds,
        ];

        $formatted = $allConversations
            ->map(fn (Conversation $c) => $this->formatConversation(
                $c,
                $user,
                (int) ($unreadByConversation[$c->id] ?? 0),
                $blockMap,
            ))
            ->sort(function (array $a, array $b): int {
                $aTime = $a['last_message_at_ts'] ?? 0;
                $bTime = $b['last_message_at_ts'] ?? 0;
                if ($aTime !== $bTime) {
                    return $bTime <=> $aTime;
                }

                return strcasecmp((string) $a['title'], (string) $b['title']);
            })
            ->values()
            ->all();

        $totalUnread = array_sum(array_map(fn ($item) => (int) $item['unread_count'], $formatted));

        return [
            'conversations' => $formatted,
            'total_unread' => $totalUnread,
        ];
    }

    public function totalUnreadCountFor(User $user): int
    {
        $directConversationIds = ConversationParticipant::where('user_id', $user->id)
            ->whereHas('conversation', fn ($q) => $q->where('type', Conversation::TYPE_DIRECT))
            ->pluck('conversation_id');

        $bannedCommunityIds = $user->communityBans()
            ->active()
            ->pluck('community_id')
            ->all();

        $memberRows = DB::table('community_user')
            ->where('user_id', $user->id)
            ->get(['community_id', 'created_at'])
            ->keyBy('community_id');

        $createdCommunityIds = Community::where('creator_id', $user->id)->pluck('id');

        $accessibleCommunityIds = $memberRows->keys()
            ->merge($createdCommunityIds)
            ->unique()
            ->reject(fn ($id) => in_array((int) $id, $bannedCommunityIds, true))
            ->values();

        $communityConversations = $accessibleCommunityIds->isNotEmpty()
            ? Conversation::where('type', Conversation::TYPE_COMMUNITY)
                ->whereIn('community_id', function ($q) use ($accessibleCommunityIds): void {
                    $q->select('id')
                        ->from('communities')
                        ->whereNull('deleted_at')
                        ->whereIn('id', $accessibleCommunityIds)
                        ->where('chat_enabled', true);
                })
                ->get(['id', 'community_id', 'type'])
            : collect();

        $directConversations = $directConversationIds->isNotEmpty()
            ? Conversation::whereIn('id', $directConversationIds)->get(['id', 'community_id', 'type'])
            : collect();

        $unreadByConversation = $this->computeUnreadCounts(
            $user,
            $directConversations->concat($communityConversations),
            $memberRows,
        );

        return array_sum($unreadByConversation);
    }

    public function markRead(User $user, Conversation $conversation): void
    {
        $latestId = $conversation->messages()->max('id');

        ConversationParticipant::updateOrCreate(
            [
                'conversation_id' => $conversation->id,
                'user_id' => $user->id,
            ],
            [
                'last_read_at' => now(),
                'last_read_message_id' => $latestId ? (int) $latestId : null,
            ]
        );
    }

    /**
     * @param  array{blocked: array<int, mixed>, blocked_by: array<int, mixed>}|null  $blockMap
     * @return array<string, mixed>
     */
    public function formatConversation(Conversation $conversation, User $viewer, int $unreadCount = 0, ?array $blockMap = null): array
    {
        $conversation->loadMissing(['latestMessage.user']);

        $latest = $conversation->latestMessage;
        $lastMessagePayload = null;
        if ($latest !== null) {
            $preview = $latest->isDeleted()
                ? $latest->displayPlaceholder()
                : Str::limit(preg_replace('/\s+/', ' ', trim((string) $latest->body)), 70);

            $lastMessagePayload = [
                'id' => $latest->id,
                'body_preview' => $preview,
                'sender_name' => $latest->user?->name ?? 'Deleted User',
                'is_deleted' => $latest->isDeleted(),
                'created_at_iso' => $latest->created_at?->toIso8601String(),
                'created_at_human' => $latest->created_at?->diffForHumans(short: true) ?? '',
            ];
        }

        if ($conversation->isCommunity()) {
            $conversation->loadMissing('community');
            $community = $conversation->community;
            $name = $community?->name ?? 'Community';

            return [
                'id' => $conversation->id,
                'type' => Conversation::TYPE_COMMUNITY,
                'title' => 't/'.$name,
                'subtitle' => 'Community chat',
                'avatar_url' => $community?->avatar_url,
                'initials' => strtoupper(substr(trim((string) $name), 0, 1) ?: 'C'),
                'url' => $community ? route('communities.show', $community) : null,
                'other_user' => null,
                'community' => $community ? [
                    'id' => $community->id,
                    'name' => $community->name,
                    'slug' => $community->slug,
                    'avatar_url' => $community->avatar_url,
                    'chat_enabled' => (bool) $community->chat_enabled,
                    'can_moderate' => $community->hasPermission($viewer, 'delete_comments'),
                ] : null,
                'unread_count' => $unreadCount,
                'last_message' => $lastMessagePayload,
                'last_message_at' => $conversation->last_message_at?->toIso8601String(),
                'last_message_at_ts' => $conversation->last_message_at?->getTimestamp() ?? 0,
            ];
        }

        $conversation->loadMissing('participants.user');
        $other = $conversation->participants
            ->firstWhere('user_id', '!=', $viewer->id)
            ?->user;

        $otherName = $other?->name ?? 'Deleted User';
        $otherUsername = $other?->username;
        $isBlocked = $other !== null && ($blockMap !== null
            ? isset($blockMap['blocked'][$other->id])
            : UserBlock::hasBlocked($viewer->id, $other->id));
        $blockedByOther = $other !== null && ($blockMap !== null
            ? isset($blockMap['blocked_by'][$other->id])
            : UserBlock::hasBlocked($other->id, $viewer->id));

        return [
            'id' => $conversation->id,
            'type' => Conversation::TYPE_DIRECT,
            'title' => $otherName,
            'subtitle' => $otherUsername ? 'u/'.preg_replace('/^(?:u\/|@)+/i', '', $otherUsername) : 'Direct message',
            'avatar_url' => $other?->avatar_url,
            'initials' => $other?->initials ?? 'U',
            'url' => $other ? route('users.show', $other) : null,
            'other_user' => $other ? [
                'id' => $other->id,
                'name' => $other->name,
                'username' => $other->username,
                'avatar_url' => $other->avatar_url,
                'initials' => $other->initials,
                'is_blocked' => $isBlocked,
                'blocked_by_other' => $blockedByOther,
                'allow_dms' => (bool) ($other->allow_dms ?? true),
            ] : null,
            'community' => null,
            'unread_count' => $unreadCount,
            'last_message' => $lastMessagePayload,
            'last_message_at' => $conversation->last_message_at?->toIso8601String(),
            'last_message_at_ts' => $conversation->last_message_at?->getTimestamp() ?? 0,
        ];
    }

    /**
     * @param  array<int, array{is_developer: bool, is_admin: bool, roles: Collection}>|null  $badgesByUser
     * @return array<string, mixed>
     */
    public function formatMessage(Message $message, User $viewer, Conversation $conversation, ?array $badgesByUser = null): array
    {
        $isDeleted = $message->isDeleted();
        $sender = $message->user;
        $roleBadge = null;

        if ($sender !== null && $badgesByUser !== null && isset($badgesByUser[$sender->id])) {
            $badgeInfo = $badgesByUser[$sender->id];
            $firstRole = $badgeInfo['roles']->first();
            if ($firstRole !== null) {
                $roleBadge = [
                    'name' => $firstRole->name,
                    'color' => $firstRole->color,
                ];
            } elseif ($badgeInfo['is_admin']) {
                $roleBadge = [
                    'name' => 'Admin',
                    'color' => 'gold',
                ];
            } elseif ($badgeInfo['is_developer']) {
                $roleBadge = [
                    'name' => 'Dev',
                    'color' => 'sky',
                ];
            }
        }

        return [
            'id' => $message->id,
            'conversation_id' => $message->conversation_id,
            'body' => $isDeleted ? '' : (string) $message->body,
            'is_deleted' => $isDeleted,
            'deleted_by_mod' => (bool) $message->deleted_by_mod,
            'placeholder' => $isDeleted ? $message->displayPlaceholder() : null,
            'is_own' => $message->user_id === $viewer->id,
            'can_delete' => $this->canDeleteMessage($viewer, $message, $conversation),
            'created_at_iso' => $message->created_at?->toIso8601String(),
            'created_at_human' => $message->created_at?->isToday()
                ? $message->created_at->format('H:i')
                : ($message->created_at?->format('M j, H:i') ?? ''),
            'sender' => $sender ? [
                'id' => $sender->id,
                'name' => $sender->name,
                'username' => $sender->username,
                'avatar_url' => $sender->avatar_url,
                'initials' => $sender->initials,
                'profile_url' => route('users.show', $sender),
                'is_developer' => $sender->isDeveloper(),
                'role_badge' => $roleBadge,
            ] : [
                'id' => null,
                'name' => 'Deleted User',
                'username' => null,
                'avatar_url' => null,
                'initials' => '?',
                'profile_url' => null,
                'is_developer' => false,
                'role_badge' => null,
            ],
        ];
    }

    private function ensureDirectParticipants(Conversation $conversation, int $userA, int $userB): void
    {
        foreach ([$userA, $userB] as $uid) {
            ConversationParticipant::firstOrCreate([
                'conversation_id' => $conversation->id,
                'user_id' => $uid,
            ]);
        }
    }

    /**
     * @param  Collection<int, Conversation>  $conversations
     * @param  Collection<int|string, object>  $memberRows
     * @return array<int, int>
     */
    private function computeUnreadCounts(User $user, Collection $conversations, Collection $memberRows): array
    {
        $conversationIds = $conversations->pluck('id')->all();
        if ($conversationIds === []) {
            return [];
        }

        $participantsByConv = ConversationParticipant::where('user_id', $user->id)
            ->whereIn('conversation_id', $conversationIds)
            ->get()
            ->keyBy('conversation_id');

        $counts = array_fill_keys($conversationIds, 0);

        $withParticipant = [];
        $withoutParticipant = [];

        foreach ($conversations as $conv) {
            $participant = $participantsByConv->get($conv->id);
            if ($participant !== null) {
                $withParticipant[$conv->id] = (int) ($participant->last_read_message_id ?? 0);
            } elseif ($conv->isCommunity() && $conv->community_id !== null) {
                $joinedAt = $memberRows->get($conv->community_id)?->created_at;
                $withoutParticipant[$conv->id] = $joinedAt;
            }
        }

        if ($withParticipant !== []) {
            $caseParts = [];
            $bindings = [];
            foreach ($withParticipant as $convId => $lastReadId) {
                $caseParts[] = 'WHEN conversation_id = ? THEN id > ?';
                $bindings[] = $convId;
                $bindings[] = $lastReadId;
            }

            $rows = Message::query()
                ->selectRaw('conversation_id, COUNT(*) as unread_total')
                ->whereIn('conversation_id', array_keys($withParticipant))
                ->whereNull('deleted_at')
                ->where(function ($q) use ($user): void {
                    $q->whereNull('user_id')->orWhere('user_id', '!=', $user->id);
                })
                ->whereRaw('(CASE '.implode(' ', $caseParts).' ELSE FALSE END)', $bindings)
                ->groupBy('conversation_id')
                ->pluck('unread_total', 'conversation_id');

            foreach ($rows as $convId => $total) {
                $counts[(int) $convId] = (int) $total;
            }
        }

        if ($withoutParticipant !== []) {
            $caseParts = [];
            $bindings = [];
            foreach ($withoutParticipant as $convId => $joinedAt) {
                if ($joinedAt !== null) {
                    $caseParts[] = 'WHEN conversation_id = ? THEN created_at > ?';
                    $bindings[] = $convId;
                    $bindings[] = $joinedAt;
                } else {
                    $caseParts[] = 'WHEN conversation_id = ? THEN TRUE';
                    $bindings[] = $convId;
                }
            }

            $rows = Message::query()
                ->selectRaw('conversation_id, COUNT(*) as unread_total')
                ->whereIn('conversation_id', array_keys($withoutParticipant))
                ->whereNull('deleted_at')
                ->where(function ($q) use ($user): void {
                    $q->whereNull('user_id')->orWhere('user_id', '!=', $user->id);
                })
                ->whereRaw('(CASE '.implode(' ', $caseParts).' ELSE FALSE END)', $bindings)
                ->groupBy('conversation_id')
                ->pluck('unread_total', 'conversation_id');

            foreach ($rows as $convId => $total) {
                $counts[(int) $convId] = (int) $total;
            }
        }

        return $counts;
    }
}
