<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Community;
use App\Models\CommunityBan;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VotingTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_voting_upvote_cancel_switch_works_via_json_and_form_post(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $community = Community::create([
            'name' => 'Star Club',
            'slug' => 'star-club',
            'creator_id' => $author->id,
        ]);
        $post = Post::create([
            'user_id' => $author->id,
            'community_id' => $community->id,
            'title' => 'First Star',
            'body' => 'Bright tonight.',
            'status' => 'approved',
        ]);

        // JSON upvote -> score 1, user_vote 1
        $this->actingAs($voter)
            ->postJson(route('posts.vote', $post), ['value' => 1])
            ->assertOk()
            ->assertExactJson(['score' => 1, 'user_vote' => 1]);

        $this->assertDatabaseHas('votes', [
            'user_id' => $voter->id,
            'votable_id' => $post->id,
            'votable_type' => Post::class,
            'value' => 1,
        ]);
        $this->assertSame(1, $post->fresh()->score);

        // JSON click upvote again -> cancels, score 0, user_vote 0
        $this->actingAs($voter)
            ->postJson(route('posts.vote', $post), ['value' => 1])
            ->assertOk()
            ->assertExactJson(['score' => 0, 'user_vote' => 0]);

        $this->assertDatabaseMissing('votes', [
            'user_id' => $voter->id,
            'votable_id' => $post->id,
            'votable_type' => Post::class,
        ]);
        $this->assertSame(0, $post->fresh()->score);

        // Standard form POST downvote -> redirects back, score -1
        $this->actingAs($voter)
            ->from(route('posts.show', $post))
            ->post(route('posts.vote', $post), ['value' => -1])
            ->assertRedirect(route('posts.show', $post));

        $this->assertDatabaseHas('votes', [
            'user_id' => $voter->id,
            'votable_id' => $post->id,
            'votable_type' => Post::class,
            'value' => -1,
        ]);
        $this->assertSame(-1, $post->fresh()->score);

        // Switch from downvote (-1) to upvote (+1) -> score +1
        $this->actingAs($voter)
            ->postJson(route('posts.vote', $post), ['value' => 1])
            ->assertOk()
            ->assertExactJson(['score' => 1, 'user_vote' => 1]);

        $this->assertDatabaseCount('votes', 1);
        $this->assertSame(1, $post->fresh()->score);
    }

    public function test_comment_and_nested_reply_voting_works_via_json_and_form_post(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $community = Community::create([
            'name' => 'Nebula',
            'slug' => 'nebula',
            'creator_id' => $author->id,
        ]);
        $post = Post::create([
            'user_id' => $author->id,
            'community_id' => $community->id,
            'title' => 'Nebula Post',
            'body' => 'Body',
            'status' => 'approved',
        ]);
        $parent = Comment::create([
            'user_id' => $author->id,
            'post_id' => $post->id,
            'body' => 'Parent comment',
        ]);
        $reply = Comment::create([
            'user_id' => $author->id,
            'post_id' => $post->id,
            'parent_id' => $parent->id,
            'body' => 'Nested reply',
        ]);

        // JSON upvote on nested reply
        $this->actingAs($voter)
            ->postJson(route('comments.vote', $reply), ['value' => 1])
            ->assertOk()
            ->assertExactJson(['score' => 1, 'user_vote' => 1]);

        $this->assertSame(1, $reply->fresh()->score);

        // Switch to downvote via form POST
        $this->actingAs($voter)
            ->from(route('posts.show', $post))
            ->post(route('comments.vote', $reply), ['value' => -1])
            ->assertRedirect(route('posts.show', $post));

        $this->assertSame(-1, $reply->fresh()->score);

        // Cancel downvote via JSON
        $this->actingAs($voter)
            ->postJson(route('comments.vote', $reply), ['value' => -1])
            ->assertOk()
            ->assertExactJson(['score' => 0, 'user_vote' => 0]);

        $this->assertSame(0, $reply->fresh()->score);
    }

    public function test_multiple_voters_and_author_self_voting_keep_score_in_sync(): void
    {
        $author = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();
        $community = Community::create([
            'name' => 'Orbit',
            'slug' => 'orbit',
            'creator_id' => $author->id,
        ]);
        $post = Post::create([
            'user_id' => $author->id,
            'community_id' => $community->id,
            'title' => 'Orbit Check',
            'body' => 'Testing sum',
            'status' => 'approved',
        ]);

        $this->actingAs($author)->postJson(route('posts.vote', $post), ['value' => 1])->assertOk();
        $this->actingAs($user2)->postJson(route('posts.vote', $post), ['value' => -1])->assertOk();
        $this->actingAs($user3)->postJson(route('posts.vote', $post), ['value' => -1])->assertOk();

        $this->assertSame(-1, $post->fresh()->score);
        $this->assertDatabaseCount('votes', 3);
    }

    public function test_invalid_vote_values_are_rejected(): void
    {
        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Validation Space',
            'slug' => 'validation-space',
            'creator_id' => $user->id,
        ]);
        $post = Post::create([
            'user_id' => $user->id,
            'community_id' => $community->id,
            'title' => 'Valid Title',
            'body' => 'Body',
            'status' => 'approved',
        ]);

        foreach ([0, 2, -2, 'up', null] as $invalid) {
            $this->actingAs($user)
                ->postJson(route('posts.vote', $post), ['value' => $invalid])
                ->assertStatus(422);
        }

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_guest_banned_private_non_member_and_unapproved_post_voting_authorization(): void
    {
        $creator = User::factory()->create();
        $bannedUser = User::factory()->create();
        $outsider = User::factory()->create();

        $publicCommunity = Community::create([
            'name' => 'Public Sky',
            'slug' => 'public-sky',
            'visibility' => 'public',
            'creator_id' => $creator->id,
        ]);
        $privateCommunity = Community::create([
            'name' => 'Private Sky',
            'slug' => 'private-sky',
            'visibility' => 'private',
            'creator_id' => $creator->id,
        ]);

        CommunityBan::create([
            'community_id' => $publicCommunity->id,
            'user_id' => $bannedUser->id,
            'banned_by' => $creator->id,
            'reason' => 'Spam',
        ]);

        $approvedPublicPost = Post::create([
            'user_id' => $creator->id,
            'community_id' => $publicCommunity->id,
            'title' => 'Public Post',
            'body' => 'Hello',
            'status' => 'approved',
        ]);
        $pendingPublicPost = Post::create([
            'user_id' => $creator->id,
            'community_id' => $publicCommunity->id,
            'title' => 'Pending Post',
            'body' => 'Waiting',
            'status' => 'pending',
        ]);
        $privatePost = Post::create([
            'user_id' => $creator->id,
            'community_id' => $privateCommunity->id,
            'title' => 'Private Post',
            'body' => 'Secret',
            'status' => 'approved',
        ]);
        $pendingComment = Comment::create([
            'user_id' => $creator->id,
            'post_id' => $pendingPublicPost->id,
            'body' => 'Comment on pending',
        ]);

        // Guest redirected on form POST, 401 on JSON
        $this->post(route('posts.vote', $approvedPublicPost), ['value' => 1])
            ->assertRedirect(route('login'));
        $this->postJson(route('posts.vote', $approvedPublicPost), ['value' => 1])
            ->assertStatus(401);

        // Banned user -> 403
        $this->actingAs($bannedUser)
            ->postJson(route('posts.vote', $approvedPublicPost), ['value' => 1])
            ->assertForbidden();

        // Non-member of private community -> 403
        $this->actingAs($outsider)
            ->postJson(route('posts.vote', $privatePost), ['value' => 1])
            ->assertForbidden();

        // Unapproved post (and its comment) -> 403 even for creator
        $this->actingAs($creator)
            ->postJson(route('posts.vote', $pendingPublicPost), ['value' => 1])
            ->assertForbidden();
        $this->actingAs($creator)
            ->postJson(route('comments.vote', $pendingComment), ['value' => 1])
            ->assertForbidden();
    }

    public function test_vote_controls_render_across_feeds_post_and_nested_comments_and_preserve_home_thumbnail_rule(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Observatory',
            'slug' => 'observatory',
            'creator_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Deep Field',
                'images' => [UploadedFile::fake()->image('field.jpg', 1400, 800)],
            ])
            ->assertRedirect();

        $post = Post::firstOrFail();
        $image = PostImage::firstOrFail();

        $comment = Comment::create([
            'user_id' => $user->id,
            'post_id' => $post->id,
            'body' => 'Amazing capture!',
        ]);
        $reply = Comment::create([
            'user_id' => $user->id,
            'post_id' => $post->id,
            'parent_id' => $comment->id,
            'body' => 'Thanks!',
        ]);

        $this->actingAs($user)->postJson(route('posts.vote', $post), ['value' => 1])->assertOk();
        $this->actingAs($user)->postJson(route('comments.vote', $reply), ['value' => -1])->assertOk();

        // Guest sees login links on vote controls
        \Illuminate\Support\Facades\Auth::logout();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Log in to upvote')
            ->assertSee('Log in to downvote');

        // Authenticated user sees vote forms and thumb_url only (never full url) on Home
        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('posts.vote', $post), false)
            ->assertSee('aria-label="Upvote"', false)
            ->assertSee('aria-label="Downvote"', false)
            ->assertSee($image->thumb_url, false)
            ->assertDontSee($image->url, false);

        // Community feed shows vote control
        $this->actingAs($user)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee(route('posts.vote', $post), false)
            ->assertSee('Open discussion');

        // Post detail shows post vote + both parent & nested reply comment vote controls
        $this->actingAs($user)
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee(route('posts.vote', $post), false)
            ->assertSee(route('comments.vote', $comment), false)
            ->assertSee(route('comments.vote', $reply), false);
    }

    public function test_deleting_comment_and_post_cleans_up_votes(): void
    {
        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Cleanup',
            'slug' => 'cleanup',
            'creator_id' => $user->id,
        ]);
        $post = Post::create([
            'user_id' => $user->id,
            'community_id' => $community->id,
            'title' => 'Delete Me',
            'body' => 'Body',
            'status' => 'approved',
        ]);
        $comment = Comment::create([
            'user_id' => $user->id,
            'post_id' => $post->id,
            'body' => 'Comment to delete',
        ]);

        $this->actingAs($user)->postJson(route('posts.vote', $post), ['value' => 1])->assertOk();
        $this->actingAs($user)->postJson(route('comments.vote', $comment), ['value' => 1])->assertOk();
        $this->assertDatabaseCount('votes', 2);

        $comment->delete();
        $this->assertSame(0, Vote::where('votable_type', Comment::class)->where('votable_id', $comment->id)->count());

        $post->delete();
        $this->assertDatabaseCount('votes', 0);
    }
}
