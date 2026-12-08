<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Community;
use App\Models\CommunityJoinRequest;
use App\Models\CommunityRole;
use App\Models\Post;
use App\Models\User;
use App\Notifications\SecurityAlertMailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class NotificationOverhaulTest extends TestCase
{
    use RefreshDatabase;

    public function test_social_comment_and_reply_notifications_without_self_or_duplicate_alerts(): void
    {
        $postAuthor = User::factory()->create();
        $commenter = User::factory()->create();
        $replier = User::factory()->create();

        $community = Community::create([
            'name' => 'Social Town',
            'slug' => 'social-town',
            'creator_id' => $postAuthor->id,
            'visibility' => 'public',
        ]);
        $community->members()->attach($postAuthor->id, ['role' => 'admin']);

        $post = Post::create([
            'user_id' => $postAuthor->id,
            'community_id' => $community->id,
            'title' => 'First Post',
            'body' => 'Hello',
            'status' => 'approved',
        ]);

        // Self-comment creates no notification
        $this->actingAs($postAuthor)->post(route('comments.store', $post), [
            'body' => 'Self note',
        ])->assertRedirect();
        $this->assertSame(0, $postAuthor->notifications()->count());

        // Comment by another user notifies postAuthor
        $this->actingAs($commenter)->post(route('comments.store', $post), [
            'body' => 'Nice post!',
        ])->assertRedirect();
        $this->assertSame(1, $postAuthor->notifications()->count());
        $this->assertSame('post_comment', $postAuthor->notifications()->first()->data['event']);

        $parentComment = Comment::where('user_id', $commenter->id)->firstOrFail();

        // Reply by replier notifies both commenter (reply) and postAuthor (post_comment)
        $this->actingAs($replier)->post(route('comments.store', $post), [
            'parent_id' => $parentComment->id,
            'body' => 'Agreed!',
        ])->assertRedirect();
        $this->assertSame(1, $commenter->notifications()->count());
        $this->assertSame('comment_reply', $commenter->notifications()->first()->data['event']);
        $this->assertSame(2, $postAuthor->notifications()->count());

        // When postAuthor replies to their own comment, no self-notification; when commenter replies to postAuthor's comment, only 1 notification
        $authorComment = Comment::where('user_id', $postAuthor->id)->firstOrFail();
        $this->actingAs($commenter)->post(route('comments.store', $post), [
            'parent_id' => $authorComment->id,
            'body' => 'Thanks!',
        ])->assertRedirect();
        // Should add exactly 1 notification (comment_reply), NOT 2
        $this->assertSame(3, $postAuthor->notifications()->count());
    }

    public function test_community_moderation_notifications_for_posts_comments_roles_join_requests_kicks_and_bans(): void
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();

        $community = Community::create([
            'name' => 'Mod Hub',
            'slug' => 'mod-hub',
            'creator_id' => $admin->id,
            'visibility' => 'private',
            'require_post_approval' => true,
        ]);
        $community->members()->attach($admin->id, ['role' => 'admin']);

        // Private join request approved
        $this->actingAs($member)->post(route('communities.join', $community))->assertRedirect();
        $joinReq = CommunityJoinRequest::where('user_id', $member->id)->firstOrFail();
        $this->actingAs($admin)->post(route('communities.requests.approve', [$community, $joinReq]))->assertRedirect();
        $this->assertSame('join_request_approved', $member->notifications()->latest()->first()->data['event']);

        // Role updated
        $role = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Helper',
            'color' => 'sky',
            'delete_comments' => true,
        ]);
        $this->actingAs($admin)->put(route('communities.members.roles.sync', [$community, $member]), [
            'role_ids' => [$role->id],
        ])->assertRedirect();
        $this->assertSame('roles_updated', $member->notifications()->latest()->first()->data['event']);

        // Post rejected with reason, then another post approved
        $rejectedPost = Post::create([
            'user_id' => $member->id,
            'community_id' => $community->id,
            'title' => 'Bad Post',
            'body' => 'Nope',
            'status' => 'pending',
        ]);
        $this->actingAs($admin)->post(route('communities.posts.reject', [$community, $rejectedPost]), [
            'rejection_reason' => 'No spam',
        ])->assertRedirect();
        $rejNotif = $member->notifications()->latest()->first();
        $this->assertSame('post_rejected', $rejNotif->data['event']);
        $this->assertStringContainsString('No spam', $rejNotif->data['body']);

        $approvedPost = Post::create([
            'user_id' => $member->id,
            'community_id' => $community->id,
            'title' => 'Good Post',
            'body' => 'Yes',
            'status' => 'pending',
        ]);
        $this->actingAs($admin)->post(route('communities.posts.approve', [$community, $approvedPost]))->assertRedirect();
        $this->assertSame('post_approved', $member->notifications()->latest()->first()->data['event']);

        // Comment & post deleted by mod
        $comment = Comment::create([
            'user_id' => $member->id,
            'post_id' => $approvedPost->id,
            'body' => 'Mod remove me',
        ]);
        $this->actingAs($admin)->delete(route('comments.destroy', $comment))->assertRedirect();
        $this->assertSame('comment_deleted_by_mod', $member->notifications()->latest()->first()->data['event']);

        $this->actingAs($admin)->delete(route('posts.destroy', $approvedPost))->assertRedirect();
        $this->assertSame('post_deleted_by_mod', $member->notifications()->latest()->first()->data['event']);

        // Kick, ban, unban (remove mod role first so admin can moderate)
        $this->actingAs($admin)->put(route('communities.members.roles.sync', [$community, $member]), [
            'role_ids' => [],
        ])->assertRedirect();
        $this->actingAs($admin)->delete(route('communities.members.kick', [$community, $member]))->assertRedirect();
        $this->assertSame('member_kicked', $member->notifications()->latest()->first()->data['event']);

        $this->actingAs($admin)->post(route('communities.members.ban', [$community, $member]), [
            'duration' => '7d',
            'reason' => 'Rule violation',
        ])->assertRedirect();
        $banNotif = $member->notifications()->latest()->first();
        $this->assertSame('member_banned', $banNotif->data['event']);
        $this->assertStringContainsString('Rule violation', $banNotif->data['body']);

        $this->actingAs($admin)->delete(route('communities.bans.destroy', [$community, $member]))->assertRedirect();
        $this->assertSame('member_unbanned', $member->notifications()->latest()->first()->data['event']);
    }

    public function test_mod_queue_alerts_notify_eligible_admins_and_mods_only(): void
    {
        $creator = User::factory()->create();
        $approverMod = User::factory()->create();
        $commentOnlyMod = User::factory()->create();
        $member = User::factory()->create();

        $community = Community::create([
            'name' => 'Queue Club',
            'slug' => 'queue-club',
            'creator_id' => $creator->id,
            'visibility' => 'private',
            'require_post_approval' => true,
        ]);
        $community->members()->attach([
            $creator->id => ['role' => 'admin'],
            $approverMod->id => ['role' => 'user'],
            $commentOnlyMod->id => ['role' => 'user'],
            $member->id => ['role' => 'user'],
        ]);

        $approveRole = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Approver',
            'color' => 'indigo',
            'approve_posts' => true,
        ]);
        $commentRole = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Comment Mod',
            'color' => 'sky',
            'delete_comments' => true,
        ]);
        $approverMod->communityRoles()->attach($approveRole->id);
        $commentOnlyMod->communityRoles()->attach($commentRole->id);

        $this->actingAs($member)->post(route('posts.store', $community), [
            'title' => 'Queued Item',
            'body' => 'Check me',
        ])->assertRedirect();

        $this->assertSame(1, $creator->notifications()->count());
        $this->assertSame(1, $approverMod->notifications()->count());
        $this->assertSame(0, $commentOnlyMod->notifications()->count());
        $this->assertSame('mod_queue', $approverMod->notifications()->first()->data['category']);
    }

    public function test_security_notifications_send_in_app_and_email_for_password_email_and_new_login(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'old@example.com']);

        // 1. Password changed -> in-app + mail
        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect();

        Notification::assertSentTo($user, SecurityAlertMailNotification::class);

        // 2. Email changed -> emails both new and old email
        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'username' => $user->username,
            'email' => 'new@example.com',
        ])->assertRedirect();

        Notification::assertSentOnDemand(SecurityAlertMailNotification::class, function ($notification, $channels, $notifiable) {
            return ($notifiable->routes['mail'] ?? null) === 'old@example.com';
        });

        // 3. Password reset -> sends SecurityAlertMailNotification
        $this->post('/logout');
        $token = Password::createToken($user);
        $this->post(route('password.store'), [
            'token' => $token,
            'email' => 'new@example.com',
            'password' => 'another-secure-pass',
            'password_confirmation' => 'another-secure-pass',
        ])->assertRedirect(route('login'));

        Notification::assertSentTo($user, SecurityAlertMailNotification::class);

        // 4. New login detection: first login records IP/UA without alert; same IP/UA no alert; different IP/UA triggers alert
        $loginUser = User::factory()->create();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1', 'HTTP_USER_AGENT' => 'BrowserA'])
            ->post('/login', ['login_id' => $loginUser->email, 'password' => 'password'])
            ->assertRedirect();
        Notification::assertNotSentTo($loginUser, SecurityAlertMailNotification::class);
        $this->post('/logout');

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1', 'HTTP_USER_AGENT' => 'BrowserA'])
            ->post('/login', ['login_id' => $loginUser->email, 'password' => 'password'])
            ->assertRedirect();
        Notification::assertNotSentTo($loginUser, SecurityAlertMailNotification::class);
        $this->post('/logout');

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2', 'HTTP_USER_AGENT' => 'BrowserB'])
            ->post('/login', ['login_id' => $loginUser->email, 'password' => 'password'])
            ->assertRedirect();
        Notification::assertSentTo($loginUser, SecurityAlertMailNotification::class);
    }

    public function test_notification_preferences_mute_optional_categories_but_never_security_or_bans(): void
    {
        $admin = User::factory()->create();
        $user = User::factory()->create();
        $other = User::factory()->create();

        $community = Community::create([
            'name' => 'Mute Test',
            'slug' => 'mute-test',
            'creator_id' => $admin->id,
            'visibility' => 'public',
        ]);
        $community->members()->attach([
            $admin->id => ['role' => 'admin'],
            $user->id => ['role' => 'user'],
        ]);

        // Mute all optional categories
        $this->actingAs($user)->put(route('notifications.preferences.update'), [
            'notify_social' => 0,
            'notify_community' => 0,
            'notify_mod_queue' => 0,
        ])->assertRedirect();

        $post = Post::create([
            'user_id' => $user->id,
            'community_id' => $community->id,
            'title' => 'Muted Post',
            'body' => 'Body',
            'status' => 'approved',
        ]);

        // Social comment is muted
        $this->actingAs($other)->post(route('comments.store', $post), ['body' => 'Ignored ping'])->assertRedirect();
        $this->assertSame(0, $user->notifications()->count());

        // Ban is mandatory -> still delivered!
        $this->actingAs($admin)->post(route('communities.members.ban', [$community, $user]), [
            'duration' => '1d',
            'reason' => 'Mandatory notice',
        ])->assertRedirect();
        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame('member_banned', $user->notifications()->first()->data['event']);

        // Security alert is mandatory -> still delivered!
        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect();
        $this->assertSame(2, $user->notifications()->count());
    }

    public function test_notification_page_filtering_open_mark_read_clear_read_and_summary_endpoint(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $community = Community::create([
            'name' => 'Filter Town',
            'slug' => 'filter-town',
            'creator_id' => $user->id,
            'visibility' => 'public',
        ]);
        $post = Post::create([
            'user_id' => $user->id,
            'community_id' => $community->id,
            'title' => 'Target Post',
            'body' => 'Body',
            'status' => 'approved',
        ]);

        $this->actingAs($other)->post(route('comments.store', $post), ['body' => 'Hey there'])->assertRedirect();
        $notif = $user->notifications()->firstOrFail();

        // Summary JSON endpoint
        $this->actingAs($user)->getJson(route('notifications.summary'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonCount(1, 'items');

        // Filter page
        $this->actingAs($user)->get(route('notifications.index', ['filter' => 'social']))
            ->assertOk()
            ->assertSee('commented on your post');

        // Open marks as read & redirects to post
        $this->actingAs($user)->get(route('notifications.open', $notif->id))
            ->assertRedirect(route('posts.show', $post, false));
        $this->assertNotNull($notif->fresh()->read_at);

        // Clear read removes it
        $this->actingAs($user)->delete(route('notifications.clear-read'))->assertRedirect();
        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_notifications_cleanup_command_prunes_old_read_and_expired_notifications(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $community = Community::create([
            'name' => 'Cleanup Town',
            'slug' => 'cleanup-town',
            'creator_id' => $user->id,
            'visibility' => 'public',
        ]);
        $post = Post::create([
            'user_id' => $user->id,
            'community_id' => $community->id,
            'title' => 'Cleanup Post',
            'body' => 'Body',
            'status' => 'approved',
        ]);

        $this->actingAs($other)->post(route('comments.store', $post), ['body' => 'One'])->assertRedirect();
        $this->actingAs($other)->post(route('comments.store', $post), ['body' => 'Two'])->assertRedirect();

        $notifs = $user->notifications()->get();
        $oldRead = $notifs[0];
        $recentUnread = $notifs[1];

        DB::table('notifications')
            ->where('id', $oldRead->id)
            ->update([
                'read_at' => now()->subDays(40),
                'created_at' => now()->subDays(40),
            ]);

        $this->artisan('notifications:cleanup')->assertSuccessful();

        $this->assertDatabaseMissing('notifications', ['id' => $oldRead->id]);
        $this->assertDatabaseHas('notifications', ['id' => $recentUnread->id]);
    }
}
