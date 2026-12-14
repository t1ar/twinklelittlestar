<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\DeveloperAuditLog;
use App\Models\PostImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeveloperRoleTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $name = 'User', ?string $username = null, bool $isDeveloper = false): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'username' => $username ?? strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $name)).'_'.fake()->unique()->numberBetween(100, 9999),
        ]);

        if ($isDeveloper) {
            $user->forceFill(['is_developer' => true])->save();
        }

        return $user;
    }

    private function makeCommunity(User $creator, string $name = 'Secret Lab', string $visibility = 'private', bool $requireApproval = true): Community
    {
        $community = Community::create([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'description' => 'Test community',
            'creator_id' => $creator->id,
            'visibility' => $visibility,
            'require_post_approval' => $requireApproval,
        ]);
        $community->members()->attach($creator->id, ['role' => 'admin']);

        return $community;
    }

    public function test_is_developer_cannot_be_mass_assigned_and_cli_manages_role(): void
    {
        $massAssigned = User::create([
            'name' => 'Sneaky',
            'username' => 'sneaky_user',
            'email' => 'sneaky@example.com',
            'password' => 'password123',
            'is_developer' => true,
            'site_banned_at' => now(),
        ]);

        $this->assertFalse($massAssigned->fresh()->isDeveloper());
        $this->assertFalse($massAssigned->fresh()->isSiteBanned());

        $this->artisan('dev:grant', ['identifier' => 'sneaky@example.com'])
            ->assertExitCode(0);

        $this->assertTrue($massAssigned->fresh()->isDeveloper());
        $this->assertDatabaseHas('developer_audit_logs', [
            'action' => 'dev.grant',
            'target_id' => $massAssigned->id,
        ]);

        $this->artisan('dev:list')
            ->expectsOutputToContain('@sneaky_user')
            ->assertExitCode(0);

        $this->artisan('dev:revoke', ['identifier' => '@sneaky_user'])
            ->assertExitCode(0);

        $this->assertFalse($massAssigned->fresh()->isDeveloper());
        $this->assertDatabaseHas('developer_audit_logs', [
            'action' => 'dev.revoke',
            'target_id' => $massAssigned->id,
        ]);
    }

    public function test_developer_has_sudo_powers_in_unjoined_private_communities_and_logs_sudo_actions(): void
    {
        $creator = $this->makeUser('Creator');
        $member = $this->makeUser('Member');
        $dev = $this->makeUser('DevUser', 'devmaster', isDeveloper: true);

        $community = $this->makeCommunity($creator, 'PrivateVault', 'private', true);
        $community->members()->attach($member->id, ['role' => 'user']);

        $pendingPost = $community->posts()->create([
            'user_id' => $member->id,
            'title' => 'Needs Review',
            'body' => 'Waiting in queue',
            'status' => 'pending',
        ]);

        $approvedPost = $community->posts()->create([
            'user_id' => $member->id,
            'title' => 'Member Post',
            'body' => 'Inside private vault',
            'status' => 'approved',
        ]);

        $memberComment = $approvedPost->comments()->create([
            'user_id' => $member->id,
            'body' => 'Member comment',
        ]);

        // Developer can view private community without joining
        $this->actingAs($dev)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('Member Post');

        // Developer can post directly (bypasses approval)
        $this->actingAs($dev)
            ->post(route('posts.store', $community), [
                'title' => 'Dev Announcement',
                'body' => 'Published immediately',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('posts', [
            'community_id' => $community->id,
            'user_id' => $dev->id,
            'title' => 'Dev Announcement',
            'status' => 'approved',
        ]);

        // Developer can comment & vote without joining
        $this->actingAs($dev)
            ->post(route('comments.store', $approvedPost), ['body' => 'Dev reply'])
            ->assertRedirect();

        $this->actingAs($dev)
            ->postJson(route('posts.vote', $approvedPost), ['value' => 1])
            ->assertOk()
            ->assertJson(['score' => 1]);

        // Developer can access Moderation Hub and approve pending post (sudo logged)
        $this->actingAs($dev)
            ->get(route('communities.manage', $community))
            ->assertOk();

        $this->actingAs($dev)
            ->post(route('communities.posts.approve', [$community, $pendingPost]))
            ->assertRedirect();

        $this->assertSame('approved', $pendingPost->fresh()->status);
        $this->assertDatabaseHas('developer_audit_logs', [
            'actor_id' => $dev->id,
            'action' => 'sudo.post.approved',
            'community_id' => $community->id,
        ]);

        // Developer can delete non-dev comment & post via sudo
        $this->actingAs($dev)
            ->delete(route('comments.destroy', $memberComment))
            ->assertRedirect();

        $this->assertDatabaseMissing('comments', ['id' => $memberComment->id]);
        $this->assertDatabaseHas('developer_audit_logs', [
            'actor_id' => $dev->id,
            'action' => 'sudo.comment.deleted',
            'community_id' => $community->id,
        ]);

        // Developer can direct-join a private community without waiting
        $this->actingAs($dev)
            ->post(route('communities.join', $community))
            ->assertRedirect();

        $this->assertTrue($community->fresh()->isMember($dev));
    }

    public function test_regular_community_actions_by_developer_do_not_create_sudo_audit_logs(): void
    {
        $dev = $this->makeUser('DevOwner', 'devowner', isDeveloper: true);
        $member = $this->makeUser('Member');
        $community = $this->makeCommunity($dev, 'DevHome', 'public', true);
        $community->members()->attach($member->id, ['role' => 'user']);

        $pendingPost = $community->posts()->create([
            'user_id' => $member->id,
            'title' => 'Regular Queue Item',
            'body' => 'Body',
            'status' => 'pending',
        ]);

        $this->actingAs($dev)
            ->post(route('communities.posts.approve', [$community, $pendingPost]))
            ->assertRedirect();

        $this->assertSame('approved', $pendingPost->fresh()->status);
        $this->assertSame(0, DeveloperAuditLog::where('action', 'sudo.post.approved')->count());
    }

    public function test_developer_immunity_from_non_devs_and_peer_developers(): void
    {
        $creator = $this->makeUser('Creator');
        $dev1 = $this->makeUser('DevOne', 'devone', isDeveloper: true);
        $dev2 = $this->makeUser('DevTwo', 'devtwo', isDeveloper: true);

        $community = $this->makeCommunity($creator, 'Hierarchy', 'public', false);
        $community->members()->attach($dev1->id, ['role' => 'user']);
        $community->members()->attach($dev2->id, ['role' => 'user']);

        $devPost = $community->posts()->create([
            'user_id' => $dev1->id,
            'title' => 'Dev Post',
            'body' => 'Protected',
            'status' => 'approved',
        ]);

        $devComment = $devPost->comments()->create([
            'user_id' => $dev1->id,
            'body' => 'Dev Comment',
        ]);

        // Creator cannot kick, ban, demote, or delete dev1's post/comment
        $this->actingAs($creator)->delete(route('communities.members.kick', [$community, $dev1]))->assertForbidden();
        $this->actingAs($creator)->post(route('communities.members.ban', [$community, $dev1]), ['duration' => '1d'])->assertForbidden();
        $this->actingAs($creator)->put(route('communities.members.roles.sync', [$community, $dev1]), ['is_admin' => false])->assertForbidden();
        $this->actingAs($creator)->delete(route('posts.destroy', $devPost))->assertForbidden();
        $this->actingAs($creator)->delete(route('comments.destroy', $devComment))->assertForbidden();

        // Peer dev2 also cannot kick, ban, site-ban, delete account, or delete dev1's post/comment
        $this->actingAs($dev2)->delete(route('communities.members.kick', [$community, $dev1]))->assertForbidden();
        $this->actingAs($dev2)->post(route('communities.members.ban', [$community, $dev1]), ['duration' => '1d'])->assertForbidden();
        $this->actingAs($dev2)->delete(route('posts.destroy', $devPost))->assertForbidden();
        $this->actingAs($dev2)->delete(route('comments.destroy', $devComment))->assertForbidden();
        $this->actingAs($dev2)->post(route('dev.users.ban', $dev1), ['duration' => 'permanent'])->assertForbidden();
        $this->actingAs($dev2)->delete(route('dev.users.destroy', $dev1))->assertForbidden();

        // Dev1 CAN delete their own comment & post
        $this->actingAs($dev1)->delete(route('comments.destroy', $devComment))->assertRedirect();
        $this->actingAs($dev1)->delete(route('posts.destroy', $devPost))->assertRedirect();
    }

    public function test_home_feed_and_notifications_stay_clean_for_developers(): void
    {
        $creator = $this->makeUser('Creator');
        $member = $this->makeUser('Member');
        $dev = $this->makeUser('DevUser', 'devclean', isDeveloper: true);

        $privateCommunity = $this->makeCommunity($creator, 'PrivateClub', 'private', true);
        $privateCommunity->members()->attach($member->id, ['role' => 'user']);

        $privateCommunity->posts()->create([
            'user_id' => $creator->id,
            'title' => 'PrivateClub Secret Post',
            'body' => 'Should not appear on dev home',
            'status' => 'approved',
        ]);

        // Home feed does not leak unjoined private community posts
        $this->actingAs($dev)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('PrivateClub Secret Post');

        // Member submitting a pending post in PrivateClub does not notify uninvolved Developer
        $this->actingAs($member)
            ->post(route('posts.store', $privateCommunity), [
                'title' => 'Queued Item',
                'body' => 'Please review',
            ])
            ->assertRedirect();

        $this->assertSame(0, $dev->notifications()->count());
        $this->assertGreaterThan(0, $creator->notifications()->count());
    }

    public function test_dev_console_access_search_site_ban_lockout_and_deletions(): void
    {
        Storage::fake('public');

        $normal = $this->makeUser('NormalGuy', 'normalguy');
        $troublemaker = $this->makeUser('Troublemaker', 'trouble99');
        $dev = $this->makeUser('DevAdmin', 'devadmin', isDeveloper: true);

        // Non-developers get 403 on /dev
        $this->get(route('dev.index'))->assertRedirect(route('login'));
        $this->actingAs($normal)->get(route('dev.index'))->assertForbidden();

        // Developer sees /dev console and ILIKE search works
        $this->actingAs($dev)
            ->get(route('dev.index', ['tab' => 'users', 'q' => 'TROUBLE']))
            ->assertOk()
            ->assertSee('u/trouble99')
            ->assertDontSee('u/normalguy');

        // Site-ban troublemaker
        $this->actingAs($dev)
            ->post(route('dev.users.ban', $troublemaker), [
                'duration' => '7d',
                'reason' => 'Spamming across communities',
            ])
            ->assertRedirect(route('dev.index', ['tab' => 'users']));

        $this->assertTrue($troublemaker->fresh()->isSiteBanned());
        $this->assertDatabaseHas('developer_audit_logs', [
            'actor_id' => $dev->id,
            'action' => 'user.site_banned',
            'target_id' => $troublemaker->id,
        ]);

        // Active session for site-banned user is immediately logged out
        $this->actingAs($troublemaker->fresh())
            ->get(route('home'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        // Password login is blocked for site-banned user (ensure guest first)
        auth()->logout();
        $this->post(route('login'), [
            'login_id' => $troublemaker->email,
            'password' => 'password',
        ])->assertSessionHasErrors('login_id');
        $this->assertGuest();

        // Google Dev Simulator login is also blocked for site-banned user
        config()->set('services.google.client_id', null);
        config()->set('services.google.client_secret', null);
        $this->post(route('auth.google.dev.submit'), [
            'name' => $troublemaker->name,
            'email' => $troublemaker->email,
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('login_id');
        $this->assertGuest();

        // Unban restores login
        $this->actingAs($dev)
            ->delete(route('dev.users.unban', $troublemaker))
            ->assertRedirect(route('dev.index', ['tab' => 'users']));

        $this->assertFalse($troublemaker->fresh()->isSiteBanned());

        auth()->logout();
        $this->post(route('login'), [
            'login_id' => $troublemaker->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($troublemaker);

        // Soft-delete community via /dev preserves storage and writes audit log, then force-delete cleans up
        $community = $this->makeCommunity($normal, 'DoomedSpace', 'public', false);
        $post = $community->posts()->create([
            'user_id' => $normal->id,
            'title' => 'Post with image',
            'body' => 'Test',
            'status' => 'approved',
        ]);
        Storage::disk('public')->put('posts/1/test.webp', 'img');
        Storage::disk('public')->put('posts/1/test_thumb.webp', 'thumb');
        PostImage::create([
            'post_id' => $post->id,
            'path' => 'posts/1/test.webp',
            'thumb_path' => 'posts/1/test_thumb.webp',
            'width' => 100,
            'height' => 100,
            'size_bytes' => 10,
            'position' => 0,
        ]);

        $this->actingAs($dev)
            ->delete(route('dev.communities.destroy', $community))
            ->assertRedirect(route('dev.index', ['tab' => 'communities', 'filter' => 'trashed']));

        $this->assertSoftDeleted('communities', ['id' => $community->id]);
        Storage::disk('public')->assertExists('posts/1/test.webp');
        Storage::disk('public')->assertExists('posts/1/test_thumb.webp');
        $this->assertDatabaseHas('developer_audit_logs', [
            'actor_id' => $dev->id,
            'action' => 'community.soft_deleted',
            'target_label' => 't/DoomedSpace',
        ]);

        $this->actingAs($dev)
            ->delete(route('dev.communities.force-destroy', $community))
            ->assertRedirect(route('dev.index', ['tab' => 'communities', 'filter' => 'trashed']));

        $this->assertDatabaseMissing('communities', ['id' => $community->id]);
        Storage::disk('public')->assertMissing('posts/1/test.webp');
        Storage::disk('public')->assertMissing('posts/1/test_thumb.webp');
        $this->assertDatabaseHas('developer_audit_logs', [
            'actor_id' => $dev->id,
            'action' => 'community.force_deleted',
            'target_label' => 't/DoomedSpace',
        ]);
    }

    public function test_dev_tag_renders_everywhere_and_stacks_with_actual_community_roles(): void
    {
        $creator = $this->makeUser('Creator');
        $dev = $this->makeUser('DevStar', 'devstar', isDeveloper: true);

        $publicCommunity = $this->makeCommunity($creator, 'StarTalk', 'public', false);

        $devPost = $publicCommunity->posts()->create([
            'user_id' => $dev->id,
            'title' => 'Dev Star Post',
            'body' => 'Hello universe',
            'status' => 'approved',
        ]);

        $devPost->comments()->create([
            'user_id' => $dev->id,
            'body' => 'Dev Star Comment',
        ]);

        // Home feed shows DEV badge
        $this->actingAs($creator)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('title="Developer"', false)
            ->assertSee('DEV');

        // Community feed shows DEV badge (and does NOT falsely show Admin since dev isn't admin here)
        $this->actingAs($creator)
            ->get(route('communities.show', $publicCommunity))
            ->assertOk()
            ->assertSee('title="Developer"', false)
            ->assertDontSee('>Admin<', false);

        // In a community where dev IS an admin, both DEV and Admin badges render
        $devCommunity = $this->makeCommunity($dev, 'DevGuild', 'public', false);
        $devCommunity->posts()->create([
            'user_id' => $dev->id,
            'title' => 'Dev Guild Post',
            'body' => 'Admin + Dev',
            'status' => 'approved',
        ]);

        $this->actingAs($creator)
            ->get(route('communities.show', $devCommunity))
            ->assertOk()
            ->assertSee('title="Developer"', false)
            ->assertSee('Admin');

        // Post detail & comment show DEV badge
        $this->actingAs($creator)
            ->get(route('posts.show', $devPost))
            ->assertOk()
            ->assertSee('title="Developer"', false);

        // User profile shows DEV badge
        $this->get(route('users.show', $dev))
            ->assertOk()
            ->assertSee('title="Developer"', false);

        // Hover card JSON includes is_developer: true
        $this->getJson(route('hover.user', $dev))
            ->assertOk()
            ->assertJson(['is_developer' => true]);

        // Navbar & sidebar show Dev Console for developer
        $this->actingAs($dev)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Dev Console');
    }
}
