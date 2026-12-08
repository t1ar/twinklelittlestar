<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Community;
use App\Models\CommunityBan;
use App\Models\CommunityJoinRequest;
use App\Models\CommunityRole;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityRolesAndModerationTest extends TestCase
{
    use RefreshDatabase;

    private function createCommunityWithCreator(array $attributes = []): array
    {
        $creator = User::factory()->create();
        $community = Community::create(array_merge([
            'name' => 'Starlight '.uniqid(),
            'slug' => 'starlight-'.uniqid(),
            'creator_id' => $creator->id,
            'visibility' => 'public',
            'require_post_approval' => false,
        ], $attributes));

        $community->members()->attach($creator->id, ['role' => 'admin']);

        return [$creator, $community];
    }

    public function test_admin_can_create_custom_roles_and_permissions_are_enforced_granularly(): void
    {
        Storage::fake('public');
        [$creator, $community] = $this->createCommunityWithCreator();

        $postMod = User::factory()->create();
        $commentMod = User::factory()->create();
        $kickMod = User::factory()->create();
        $regularUser = User::factory()->create();

        $community->members()->attach([
            $postMod->id => ['role' => 'user'],
            $commentMod->id => ['role' => 'user'],
            $kickMod->id => ['role' => 'user'],
            $regularUser->id => ['role' => 'user'],
        ]);

        // Creator creates 3 distinct custom roles
        $this->actingAs($creator)->post(route('communities.roles.store', $community), [
            'name' => 'Post Mod',
            'color' => 'sky',
            'delete_posts' => 1,
        ])->assertRedirect();

        $this->actingAs($creator)->post(route('communities.roles.store', $community), [
            'name' => 'Comment Mod',
            'color' => 'emerald',
            'delete_comments' => 1,
        ])->assertRedirect();

        $this->actingAs($creator)->post(route('communities.roles.store', $community), [
            'name' => 'Bouncer',
            'color' => 'amber',
            'kick_members' => 1,
        ])->assertRedirect();

        $postRole = CommunityRole::where('community_id', $community->id)->where('name', 'Post Mod')->firstOrFail();
        $commentRole = CommunityRole::where('community_id', $community->id)->where('name', 'Comment Mod')->firstOrFail();
        $kickRole = CommunityRole::where('community_id', $community->id)->where('name', 'Bouncer')->firstOrFail();

        $this->actingAs($creator)->put(route('communities.members.roles.sync', [$community, $postMod]), [
            'role_ids' => [$postRole->id],
        ])->assertRedirect();
        $this->actingAs($creator)->put(route('communities.members.roles.sync', [$community, $commentMod]), [
            'role_ids' => [$commentRole->id],
        ])->assertRedirect();
        $this->actingAs($creator)->put(route('communities.members.roles.sync', [$community, $kickMod]), [
            'role_ids' => [$kickRole->id],
        ])->assertRedirect();

        $post = Post::create([
            'user_id' => $regularUser->id,
            'community_id' => $community->id,
            'title' => 'User post',
            'body' => 'Body',
            'status' => 'approved',
        ]);
        $comment = Comment::create([
            'user_id' => $regularUser->id,
            'post_id' => $post->id,
            'body' => 'User comment',
        ]);

        // Post Mod cannot delete comment, kick, or ban
        $this->actingAs($postMod)->delete(route('comments.destroy', $comment))->assertForbidden();
        $this->actingAs($postMod)->delete(route('communities.members.kick', [$community, $regularUser]))->assertForbidden();
        $this->actingAs($postMod)->post(route('communities.members.ban', [$community, $regularUser]), ['duration' => '1d'])->assertForbidden();

        // Comment Mod cannot delete post
        $this->actingAs($commentMod)->delete(route('posts.destroy', $post))->assertForbidden();

        // Comment Mod CAN delete comment
        $this->actingAs($commentMod)->delete(route('comments.destroy', $comment))->assertRedirect();
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);

        // Post Mod CAN delete post
        $this->actingAs($postMod)->delete(route('posts.destroy', $post))->assertRedirect();
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);

        // Kick Mod cannot ban, and cannot kick another mod or creator
        $this->actingAs($kickMod)->post(route('communities.members.ban', [$community, $regularUser]), ['duration' => '1d'])->assertForbidden();
        $this->actingAs($kickMod)->delete(route('communities.members.kick', [$community, $postMod]))->assertForbidden();
        $this->actingAs($kickMod)->delete(route('communities.members.kick', [$community, $creator]))->assertForbidden();

        // Kick Mod CAN kick regular user, who can rejoin
        $this->actingAs($kickMod)->delete(route('communities.members.kick', [$community, $regularUser]))->assertRedirect();
        $this->assertFalse($community->isMember($regularUser));
        $this->actingAs($regularUser)->post(route('communities.join', $community))->assertRedirect();
        $this->assertTrue($community->isMember($regularUser));
    }

    public function test_member_with_multiple_custom_roles_gets_union_of_permissions(): void
    {
        [$creator, $community] = $this->createCommunityWithCreator();
        $multiMod = User::factory()->create();
        $author = User::factory()->create();
        $community->members()->attach([
            $multiMod->id => ['role' => 'user'],
            $author->id => ['role' => 'user'],
        ]);

        $r1 = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Post Cleaner',
            'color' => 'sky',
            'delete_posts' => true,
        ]);
        $r2 = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Comment Cleaner',
            'color' => 'rose',
            'delete_comments' => true,
        ]);

        $this->actingAs($creator)->put(route('communities.members.roles.sync', [$community, $multiMod]), [
            'role_ids' => [$r1->id, $r2->id],
        ])->assertRedirect();

        $this->assertTrue($community->hasPermission($multiMod, 'delete_posts'));
        $this->assertTrue($community->hasPermission($multiMod, 'delete_comments'));
        $this->assertFalse($community->hasPermission($multiMod, 'ban_members'));
    }

    public function test_creator_cannot_leave_or_be_demoted_and_admin_hierarchy_is_enforced(): void
    {
        [$creator, $community] = $this->createCommunityWithCreator();
        $admin2 = User::factory()->create();
        $community->members()->attach($admin2->id, ['role' => 'admin']);

        // Creator cannot leave
        $this->actingAs($creator)->delete(route('communities.leave', $community))->assertForbidden();

        // Admin2 cannot demote Creator
        $this->actingAs($admin2)->put(route('communities.members.roles.sync', [$community, $creator]), [
            'is_admin' => 0,
        ])->assertForbidden();

        // Creator can demote Admin2
        $this->actingAs($creator)->put(route('communities.members.roles.sync', [$community, $admin2]), [
            'is_admin' => 0,
        ])->assertRedirect();
        $this->assertFalse($community->isAdmin($admin2));
    }

    public function test_temporary_and_permanent_bans_block_access_and_expire_or_unban_cleanly(): void
    {
        [$creator, $community] = $this->createCommunityWithCreator();
        $target = User::factory()->create();
        $community->members()->attach($target->id, ['role' => 'user']);

        // Temporary 7-day ban
        $this->actingAs($creator)->post(route('communities.members.ban', [$community, $target]), [
            'duration' => '7d',
            'reason' => 'Spamming',
        ])->assertRedirect();

        $this->assertFalse($community->isMember($target));
        $this->assertTrue($community->isBanned($target));

        // Banned user cannot rejoin or post
        $this->actingAs($target)->post(route('communities.join', $community))->assertForbidden();
        $this->actingAs($target)->post(route('posts.store', $community), [
            'title' => 'Blocked',
            'body' => 'Blocked',
        ])->assertForbidden();

        // Expired ban automatically restores access
        CommunityBan::where('community_id', $community->id)
            ->where('user_id', $target->id)
            ->update(['expires_at' => now()->subMinute()]);

        $this->assertFalse($community->isBanned($target));
        $this->actingAs($target)->post(route('communities.join', $community))->assertRedirect();
        $this->assertTrue($community->isMember($target));

        // Permanent ban + explicit unban
        $this->actingAs($creator)->post(route('communities.members.ban', [$community, $target]), [
            'duration' => 'permanent',
            'reason' => 'Severe abuse',
        ])->assertRedirect();
        $this->assertTrue($community->isBanned($target));

        $this->actingAs($creator)->delete(route('communities.bans.destroy', [$community, $target]))->assertRedirect();
        $this->assertFalse($community->isBanned($target));
    }

    public function test_private_community_visibility_join_requests_and_homepage_filtering(): void
    {
        [$creator, $privateCommunity] = $this->createCommunityWithCreator([
            'name' => 'Secret Club',
            'slug' => 'secret-club',
            'visibility' => 'private',
        ]);
        [, $publicCommunity] = $this->createCommunityWithCreator([
            'name' => 'Open Town',
            'slug' => 'open-town',
            'visibility' => 'public',
        ]);

        $outsider = User::factory()->create();
        $member = User::factory()->create();
        $privateCommunity->members()->attach($member->id, ['role' => 'user']);

        $privatePost = Post::create([
            'user_id' => $creator->id,
            'community_id' => $privateCommunity->id,
            'title' => 'Secret Roadmap',
            'body' => 'Classified',
            'status' => 'approved',
        ]);
        $publicPost = Post::create([
            'user_id' => $outsider->id,
            'community_id' => $publicCommunity->id,
            'title' => 'Public Welcome',
            'body' => 'Hello all',
            'status' => 'approved',
        ]);

        // Listed in /communities with Private badge
        $this->get(route('communities.index'))
            ->assertOk()
            ->assertSee('Secret Club')
            ->assertSee('Private');

        // Homepage: guest & outsider see public post only; member sees both; Popular Communities hides private
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Public Welcome')
            ->assertDontSee('Secret Roadmap')
            ->assertDontSee('Secret Club');

        $this->actingAs($outsider)->get(route('home'))
            ->assertOk()
            ->assertSee('Public Welcome')
            ->assertDontSee('Secret Roadmap');

        $this->actingAs($member)->get(route('home'))
            ->assertOk()
            ->assertSee('Public Welcome')
            ->assertSee('Secret Roadmap');

        // Outsider gets private gate on /t/{slug} and 403 on post/comment
        $this->actingAs($outsider)->get(route('communities.show', $privateCommunity))
            ->assertOk()
            ->assertSee('This is a private community')
            ->assertDontSee('Secret Roadmap');

        $this->actingAs($outsider)->get(route('posts.show', $privatePost))->assertForbidden();
        $this->actingAs($outsider)->post(route('posts.store', $privateCommunity), [
            'title' => 'Sneak',
            'body' => 'Sneak',
        ])->assertForbidden();
        $this->actingAs($outsider)->post(route('comments.store', $privatePost), [
            'body' => 'Sneak comment',
        ])->assertForbidden();

        // Any logged-in non-banned user can post & comment in PUBLIC community without joining
        $this->actingAs($member)->post(route('posts.store', $publicCommunity), [
            'title' => 'Guest-ish public post',
            'body' => 'Allowed without joining',
        ])->assertRedirect();

        // Outsider requests to join private community; creator approves
        $this->actingAs($outsider)->post(route('communities.join', $privateCommunity))->assertRedirect();
        $joinReq = CommunityJoinRequest::where('community_id', $privateCommunity->id)
            ->where('user_id', $outsider->id)
            ->firstOrFail();
        $this->assertSame('pending', $joinReq->status);

        $this->actingAs($creator)->post(route('communities.requests.approve', [$privateCommunity, $joinReq]))->assertRedirect();
        $this->assertTrue($privateCommunity->isMember($outsider));

        // Now outsider can view private post and comment
        $this->actingAs($outsider)->get(route('posts.show', $privatePost))->assertOk()->assertSee('Secret Roadmap');
        $this->actingAs($outsider)->post(route('comments.store', $privatePost), ['body' => 'Glad to be here!'])->assertRedirect();
    }

    public function test_approve_first_posts_queue_rejection_and_auto_approve_on_disable(): void
    {
        [$creator, $community] = $this->createCommunityWithCreator([
            'require_post_approval' => true,
        ]);
        $approver = User::factory()->create();
        $author = User::factory()->create();
        $otherUser = User::factory()->create();

        $community->members()->attach([
            $approver->id => ['role' => 'user'],
            $author->id => ['role' => 'user'],
        ]);

        $approveRole = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Gatekeeper',
            'color' => 'indigo',
            'approve_posts' => true,
        ]);
        $approver->communityRoles()->attach($approveRole->id);

        // Regular author's post starts pending
        $this->actingAs($author)->post(route('posts.store', $community), [
            'title' => 'Needs Review',
            'body' => 'Review me',
        ])->assertRedirect();

        $pendingPost = Post::where('title', 'Needs Review')->firstOrFail();
        $this->assertSame('pending', $pendingPost->status);

        // Hidden from homepage and community feed; otherUser gets 403; commenting blocked
        $this->get(route('home'))->assertDontSee('Needs Review');
        $this->actingAs($otherUser)->get(route('communities.show', $community))->assertDontSee('Needs Review');
        $this->actingAs($otherUser)->get(route('posts.show', $pendingPost))->assertForbidden();
        $this->actingAs($author)->post(route('comments.store', $pendingPost), ['body' => 'Early comment'])->assertForbidden();

        // Approver bypasses queue for own post
        $this->actingAs($approver)->post(route('posts.store', $community), [
            'title' => 'Instant Mod Post',
            'body' => 'Bypassed',
        ])->assertRedirect();
        $this->assertSame('approved', Post::where('title', 'Instant Mod Post')->firstOrFail()->status);

        // Approver rejects first post with reason
        $this->actingAs($approver)->post(route('communities.posts.reject', [$community, $pendingPost]), [
            'rejection_reason' => 'Off-topic',
        ])->assertRedirect();
        $pendingPost->refresh();
        $this->assertSame('rejected', $pendingPost->status);
        $this->assertSame('Off-topic', $pendingPost->rejection_reason);

        // Another pending post gets auto-approved when Admin disables approve-first
        $this->actingAs($author)->post(route('posts.store', $community), [
            'title' => 'Queued Before Disable',
            'body' => 'Waiting',
        ])->assertRedirect();
        $queuedPost = Post::where('title', 'Queued Before Disable')->firstOrFail();
        $this->assertSame('pending', $queuedPost->status);

        $this->actingAs($creator)->put(route('communities.settings.update', $community), [
            'visibility' => 'public',
            'require_post_approval' => 0,
        ])->assertRedirect();

        $queuedPost->refresh();
        $this->assertSame('approved', $queuedPost->status);
        $this->get(route('home'))->assertSee('Queued Before Disable');
    }
}
