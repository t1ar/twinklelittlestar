<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Notifications\SecurityAlertMailNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

class NotificationService
{
    public function send(
        User $recipient,
        string $category,
        string $event,
        string $title,
        string $body,
        string $url,
        bool $mandatory = false,
    ): void {
        if (! $recipient->wantsNotification($category, $mandatory)) {
            return;
        }

        $recipient->notify(new AppNotification($category, $event, $title, $body, $url, $mandatory));
    }

    public function sendSecurity(
        User $recipient,
        string $event,
        string $title,
        string $body,
        string $url,
        ?string $alsoEmailAddress = null,
    ): void {
        $recipient->notify(new AppNotification('security', $event, $title, $body, $url, true));

        $mail = new SecurityAlertMailNotification(
            subjectLine: "[Twinkle Security] {$title}",
            title: $title,
            body: $body,
            actionUrl: $url,
        );

        try {
            $recipient->notify($mail);

            if ($alsoEmailAddress !== null && $alsoEmailAddress !== '' && $alsoEmailAddress !== $recipient->email) {
                Notification::route('mail', $alsoEmailAddress)->notify($mail);
            }
        } catch (Throwable $e) {
            Log::warning('Failed to send security alert email.', [
                'user_id' => $recipient->id,
                'event' => $event,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function commentCreated(Comment $comment, Post $post, ?Comment $parentComment, User $actor): void
    {
        $postUrl = route('posts.show', $post, false);
        $trimmed = trim((string) ($comment->body ?? ''));
        $excerpt = $trimmed !== ''
            ? Str::limit($trimmed, 100)
            : ($comment->hasImage() ? '[Image]' : '');
        $notifiedUserIds = [];

        if ($parentComment !== null && $parentComment->user_id !== $actor->id) {
            $parentAuthor = $parentComment->relationLoaded('user') ? $parentComment->user : $parentComment->user()->first();
            if ($parentAuthor !== null) {
                $this->send(
                    recipient: $parentAuthor,
                    category: 'social',
                    event: 'comment_reply',
                    title: "{$actor->name} replied to your comment",
                    body: "\"{$excerpt}\" on \"{$post->title}\"",
                    url: $postUrl,
                );
                $notifiedUserIds[] = $parentAuthor->id;
            }
        }

        if ($post->user_id !== $actor->id && ! in_array($post->user_id, $notifiedUserIds, true)) {
            $postAuthor = $post->relationLoaded('user') ? $post->user : $post->user()->first();
            if ($postAuthor !== null) {
                $this->send(
                    recipient: $postAuthor,
                    category: 'social',
                    event: 'post_comment',
                    title: "{$actor->name} commented on your post",
                    body: "\"{$excerpt}\" on \"{$post->title}\"",
                    url: $postUrl,
                );
            }
        }
    }

    public function postApproved(Post $post, ?User $actor = null): void
    {
        if ($actor !== null && $actor->id === $post->user_id) {
            return;
        }

        $author = $post->relationLoaded('user') ? $post->user : $post->user()->first();
        $community = $post->relationLoaded('community') ? $post->community : $post->community()->first();
        if ($author === null || $community === null) {
            return;
        }

        $this->send(
            recipient: $author,
            category: 'community',
            event: 'post_approved',
            title: "Your post in t/{$community->name} was approved",
            body: "\"{$post->title}\" is now visible to the community.",
            url: route('posts.show', $post, false),
        );
    }

    public function postRejected(Post $post, ?string $reason, ?User $actor = null): void
    {
        if ($actor !== null && $actor->id === $post->user_id) {
            return;
        }

        $author = $post->relationLoaded('user') ? $post->user : $post->user()->first();
        $community = $post->relationLoaded('community') ? $post->community : $post->community()->first();
        if ($author === null || $community === null) {
            return;
        }

        $body = $reason !== null && trim($reason) !== ''
            ? "\"{$post->title}\" was rejected. Reason: {$reason}"
            : "\"{$post->title}\" was rejected by moderators.";

        $this->send(
            recipient: $author,
            category: 'community',
            event: 'post_rejected',
            title: "Your post in t/{$community->name} was rejected",
            body: $body,
            url: route('posts.show', $post, false),
        );
    }

    public function postDeletedByMod(Post $post, User $actor): void
    {
        if ($actor->id === $post->user_id) {
            return;
        }

        $author = $post->relationLoaded('user') ? $post->user : $post->user()->first();
        $community = $post->relationLoaded('community') ? $post->community : $post->community()->first();
        if ($author === null || $community === null) {
            return;
        }

        $this->send(
            recipient: $author,
            category: 'community',
            event: 'post_deleted_by_mod',
            title: "Your post in t/{$community->name} was removed",
            body: "\"{$post->title}\" was removed by a moderator.",
            url: route('communities.show', $community, false),
        );
    }

    public function commentDeletedByMod(Comment $comment, User $actor): void
    {
        if ($actor->id === $comment->user_id) {
            return;
        }

        $author = $comment->relationLoaded('user') ? $comment->user : $comment->user()->first();
        $post = $comment->relationLoaded('post') ? $comment->post : $comment->post()->first();
        $community = $post?->community()->first();
        if ($author === null || $post === null || $community === null) {
            return;
        }

        $this->send(
            recipient: $author,
            category: 'community',
            event: 'comment_deleted_by_mod',
            title: "Your comment in t/{$community->name} was removed",
            body: "A moderator removed your comment on \"{$post->title}\".",
            url: route('posts.show', $post, false),
        );
    }

    public function joinRequestApproved(Community $community, User $target): void
    {
        $this->send(
            recipient: $target,
            category: 'community',
            event: 'join_request_approved',
            title: "Join request approved for t/{$community->name}",
            body: "You are now a member of t/{$community->name}.",
            url: route('communities.show', $community, false),
        );
    }

    public function joinRequestRejected(Community $community, User $target): void
    {
        $this->send(
            recipient: $target,
            category: 'community',
            event: 'join_request_rejected',
            title: "Join request declined for t/{$community->name}",
            body: "Moderators declined your request to join t/{$community->name}.",
            url: route('communities.show', $community, false),
        );
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    public function rolesUpdated(Community $community, User $target, bool $isAdmin, array $roleNames, User $actor): void
    {
        if ($actor->id === $target->id) {
            return;
        }

        $parts = [];
        if ($isAdmin) {
            $parts[] = 'Admin';
        }
        if ($roleNames !== []) {
            $parts[] = implode(', ', $roleNames);
        }

        $summary = $parts !== [] ? implode(' + ', $parts) : 'Regular User (no mod roles)';

        $this->send(
            recipient: $target,
            category: 'community',
            event: 'roles_updated',
            title: "Your roles in t/{$community->name} were updated",
            body: "Current roles: {$summary}.",
            url: route('communities.show', $community, false),
        );
    }

    public function memberKicked(Community $community, User $target): void
    {
        $this->send(
            recipient: $target,
            category: 'community',
            event: 'member_kicked',
            title: "You were kicked from t/{$community->name}",
            body: 'A moderator removed you from this community. You may rejoin later.',
            url: route('communities.show', $community, false),
            mandatory: true,
        );
    }

    public function memberBanned(Community $community, User $target, ?string $reason, ?Carbon $expiresAt): void
    {
        $durationText = $expiresAt !== null
            ? 'until '.$expiresAt->format('M j, Y H:i').' UTC'
            : 'permanently';

        $body = $reason !== null && trim($reason) !== ''
            ? "You were banned {$durationText}. Reason: {$reason}"
            : "You were banned {$durationText}.";

        $this->send(
            recipient: $target,
            category: 'community',
            event: 'member_banned',
            title: "You were banned from t/{$community->name}",
            body: $body,
            url: route('communities.show', $community, false),
            mandatory: true,
        );
    }

    public function memberUnbanned(Community $community, User $target): void
    {
        $this->send(
            recipient: $target,
            category: 'community',
            event: 'member_unbanned',
            title: "Your ban in t/{$community->name} was lifted",
            body: "You can now participate in t/{$community->name} again.",
            url: route('communities.show', $community, false),
        );
    }

    public function pendingPostQueued(Community $community, Post $post, User $author): void
    {
        $recipients = $community->modRecipientsForPermission('approve_posts', $author->id);
        $url = route('communities.manage', [$community, 'tab' => 'queue'], false);

        foreach ($recipients as $recipient) {
            $this->send(
                recipient: $recipient,
                category: 'mod_queue',
                event: 'pending_post_queued',
                title: "New post awaiting approval in t/{$community->name}",
                body: "{$author->name} submitted \"{$post->title}\".",
                url: $url,
            );
        }
    }

    public function joinRequestSubmitted(Community $community, User $requester): void
    {
        $recipients = $community->modRecipientsForPermission('manage_join_requests', $requester->id);
        $url = route('communities.manage', [$community, 'tab' => 'requests'], false);

        foreach ($recipients as $recipient) {
            $this->send(
                recipient: $recipient,
                category: 'mod_queue',
                event: 'join_request_submitted',
                title: "New join request for t/{$community->name}",
                body: "{$requester->name} requested to join t/{$community->name}.",
                url: $url,
            );
        }
    }

    public function passwordChanged(User $user): void
    {
        $this->sendSecurity(
            recipient: $user,
            event: 'password_changed',
            title: 'Your password was changed',
            body: 'Your Twinkle account password was recently updated.',
            url: route('settings', [], false),
        );
    }

    public function passwordReset(User $user): void
    {
        $this->sendSecurity(
            recipient: $user,
            event: 'password_reset',
            title: 'Your password was reset',
            body: 'Your Twinkle account password was reset using the password recovery flow.',
            url: route('settings', [], false),
        );
    }

    public function emailChanged(User $user, string $oldEmail): void
    {
        $this->sendSecurity(
            recipient: $user,
            event: 'email_changed',
            title: 'Your email address was changed',
            body: "Your account email was changed from {$oldEmail} to {$user->email}.",
            url: route('profile.edit', [], false),
            alsoEmailAddress: $oldEmail,
        );
    }

    public function newLoginDetected(User $user, string $ip, string $userAgent): void
    {
        $shortUa = Str::limit($userAgent, 120);
        $this->sendSecurity(
            recipient: $user,
            event: 'new_login',
            title: 'New login from a different IP or browser',
            body: "A sign-in occurred from IP {$ip} ({$shortUa}).",
            url: route('settings', [], false),
        );
    }

    public function usernameChanged(User $user, string $oldUsername): void
    {
        $this->sendSecurity(
            recipient: $user,
            event: 'username_changed',
            title: 'Your u/tag was changed',
            body: "Your user tag was changed from u/{$oldUsername} to u/{$user->username}.",
            url: route('users.show', $user, false),
        );
    }

    public function communityScheduledForDeletion(Community $community, User $actor, bool $byStaff = false): void
    {
        $graceDays = Community::SOFT_DELETE_GRACE_DAYS;
        $title = $byStaff
            ? "t/{$community->name} was removed by site staff"
            : "t/{$community->name} was scheduled for deletion";

        $body = $byStaff
            ? "Site staff (u/{$actor->username}) scheduled t/{$community->name} for deletion. It will be permanently removed after {$graceDays} days unless restored by site staff."
            : "Creator u/{$actor->username} scheduled t/{$community->name} for deletion. They can restore it within {$graceDays} days before permanent removal.";

        foreach ($community->staffNotificationRecipients($actor->id) as $recipient) {
            $url = ($community->isCreator($recipient) || $recipient->isDeveloper())
                ? route('communities.show', $community, false)
                : route('communities.index', [], false);

            $this->send(
                recipient: $recipient,
                category: 'community',
                event: 'community_deleted',
                title: $title,
                body: $body,
                url: $url,
            );
        }
    }

    public function communityRestored(Community $community, User $actor, bool $byStaff = false): void
    {
        $title = "t/{$community->name} has been restored";
        $body = $byStaff
            ? "Site staff (u/{$actor->username}) restored t/{$community->name}."
            : "Creator u/{$actor->username} restored t/{$community->name}.";
        $url = route('communities.show', $community, false);

        foreach ($community->staffNotificationRecipients($actor->id) as $recipient) {
            $this->send(
                recipient: $recipient,
                category: 'community',
                event: 'community_restored',
                title: $title,
                body: $body,
                url: $url,
            );
        }
    }
}
