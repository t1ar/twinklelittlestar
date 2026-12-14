<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\CommunityBan;
use App\Models\CommunityRole;
use App\Models\DeveloperAuditLog;
use App\Models\Poll;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PollPostTest extends TestCase
{
    use RefreshDatabase;

    private function createCommunity(User $owner, array $overrides = []): Community
    {
        $community = Community::create(array_merge([
            'name' => 'PollClub',
            'slug' => 'PollClub',
            'creator_id' => $owner->id,
            'visibility' => 'public',
            'allow_polls' => true,
            'allow_tierlists' => true,
        ], $overrides));

        $community->members()->attach($owner->id, ['role' => 'admin']);

        return $community;
    }

    public function test_user_can_create_poll_only_post_and_combined_post(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $community = $this->createCommunity($user);

        // Poll-only post
        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Favorite Language?',
                'include_poll' => '1',
                'poll_question' => 'Which one do you use daily?',
                'poll_duration' => '3d',
                'poll_options' => ['PHP', 'TypeScript', 'Rust'],
            ])
            ->assertRedirect();

        $post = Post::where('title', 'Favorite Language?')->firstOrFail();
        $this->assertNotNull($post->poll);
        $this->assertSame('Which one do you use daily?', $post->poll->question);
        $this->assertFalse($post->poll->allow_multiple);
        $this->assertNotNull($post->poll->closes_at);
        $this->assertCount(3, $post->poll->options);

        // Combined post (body + image + multi-choice poll)
        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Combined Post',
                'body' => 'Context paragraph here.',
                'images' => [UploadedFile::fake()->image('pic.png', 200, 200)],
                'include_poll' => '1',
                'poll_allow_multiple' => '1',
                'poll_duration' => 'none',
                'poll_options' => ['Alpha', 'Beta'],
            ])
            ->assertRedirect();

        $combined = Post::where('title', 'Combined Post')->firstOrFail();
        $this->assertSame('Context paragraph here.', $combined->body);
        $this->assertCount(1, $combined->images);
        $this->assertNotNull($combined->poll);
        $this->assertTrue($combined->poll->allow_multiple);
        $this->assertNull($combined->poll->closes_at);
    }

    public function test_poll_validation_and_community_toggle_are_enforced(): void
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $community = $this->createCommunity($admin, ['allow_polls' => false]);
        $community->members()->attach($member->id, ['role' => 'user']);

        // Disabled in community
        $this->actingAs($member)
            ->post(route('posts.store', $community), [
                'title' => 'Blocked Poll',
                'include_poll' => '1',
                'poll_options' => ['Yes', 'No'],
            ])
            ->assertSessionHasErrors('poll');

        // Re-enable via settings
        $this->actingAs($admin)
            ->put(route('communities.settings.update', $community), [
                'visibility' => 'public',
                'allow_polls' => '1',
            ])
            ->assertRedirect();

        $this->assertTrue($community->fresh()->allow_polls);

        // Fewer than 2 options
        $this->actingAs($member)
            ->post(route('posts.store', $community), [
                'title' => 'Too Few',
                'include_poll' => '1',
                'poll_options' => ['Only One', ''],
            ])
            ->assertSessionHasErrors('poll_options');

        // Past custom expiry date
        $this->actingAs($member)
            ->post(route('posts.store', $community), [
                'title' => 'Past Expiry',
                'include_poll' => '1',
                'poll_duration' => 'custom',
                'poll_closes_at' => now()->subHour()->format('Y-m-d\TH:i'),
                'poll_options' => ['A', 'B'],
            ])
            ->assertSessionHasErrors('poll_closes_at');
    }

    public function test_custom_poll_closing_time_converts_from_user_timezone_to_utc(): void
    {
        $author = User::factory()->create();
        $community = $this->createCommunity($author);

        $localClose = now()->addDays(10)->setTimezone('Asia/Jakarta')->setTime(23, 30, 0);
        $expectedUtc = $localClose->copy()->utc();

        $this->actingAs($author)
            ->post(route('posts.store', $community), [
                'title' => 'Timezone Poll',
                'include_poll' => '1',
                'poll_duration' => 'custom',
                'poll_closes_at' => $localClose->format('Y-m-d\TH:i'),
                'poll_timezone' => 'Asia/Jakarta',
                'poll_options' => ['Yes', 'No'],
            ])
            ->assertRedirect();

        $post = Post::where('title', 'Timezone Poll')->firstOrFail();
        $this->assertNotNull($post->poll);
        $this->assertSame(
            $expectedUtc->format('Y-m-d H:i:00'),
            $post->poll->closes_at?->copy()->utc()->format('Y-m-d H:i:s'),
        );
    }

    public function test_single_and_multiple_choice_voting_change_and_retract(): void
    {
        $author = User::factory()->create();
        $voter1 = User::factory()->create();
        $voter2 = User::factory()->create();
        $community = $this->createCommunity($author);

        $post = Post::create([
            'user_id' => $author->id,
            'community_id' => $community->id,
            'title' => 'Single Choice Poll',
            'status' => 'approved',
        ]);
        $singlePoll = $post->poll()->create(['allow_multiple' => false]);
        $optA = $singlePoll->options()->create(['label' => 'Option A', 'position' => 0]);
        $optB = $singlePoll->options()->create(['label' => 'Option B', 'position' => 1]);

        // Cast single vote
        $this->actingAs($voter1)
            ->postJson(route('polls.vote', $singlePoll), ['option_ids' => [$optA->id]])
            ->assertOk()
            ->assertJsonPath('total_voters', 1)
            ->assertJsonPath('has_voted', true)
            ->assertJsonPath('user_option_ids', [$optA->id]);

        // Switch vote to B
        $this->actingAs($voter1)
            ->postJson(route('polls.vote', $singlePoll), ['option_ids' => [$optB->id]])
            ->assertOk()
            ->assertJsonPath('total_voters', 1)
            ->assertJsonPath('user_option_ids', [$optB->id]);

        // Reject multiple options on single-choice poll
        $this->actingAs($voter1)
            ->postJson(route('polls.vote', $singlePoll), ['option_ids' => [$optA->id, $optB->id]])
            ->assertUnprocessable();

        // Retract vote
        $this->actingAs($voter1)
            ->postJson(route('polls.vote', $singlePoll), ['option_ids' => []])
            ->assertOk()
            ->assertJsonPath('total_voters', 0)
            ->assertJsonPath('has_voted', false);

        // Multi-choice poll
        $multiPost = Post::create([
            'user_id' => $author->id,
            'community_id' => $community->id,
            'title' => 'Multi Choice Poll',
            'status' => 'approved',
        ]);
        $multiPoll = $multiPost->poll()->create(['allow_multiple' => true]);
        $m1 = $multiPoll->options()->create(['label' => 'One', 'position' => 0]);
        $m2 = $multiPoll->options()->create(['label' => 'Two', 'position' => 1]);

        $this->actingAs($voter1)
            ->postJson(route('polls.vote', $multiPoll), ['option_ids' => [$m1->id, $m2->id]])
            ->assertOk()
            ->assertJsonPath('total_voters', 1)
            ->assertJsonPath('total_votes', 2);

        $this->actingAs($voter2)
            ->postJson(route('polls.vote', $multiPoll), ['option_ids' => [$m1->id]])
            ->assertOk()
            ->assertJsonPath('total_voters', 2)
            ->assertJsonPath('total_votes', 3);
    }

    public function test_poll_expiration_early_close_and_permissions(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $mod = User::factory()->create();
        $other = User::factory()->create();
        $banned = User::factory()->create();

        $community = $this->createCommunity($owner);
        $community->members()->attach([$author->id, $mod->id, $other->id, $banned->id], ['role' => 'user']);

        $modRole = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Post Mod',
            'color' => 'blue',
            'delete_posts' => true,
        ]);
        $modRole->users()->attach($mod->id);

        CommunityBan::create([
            'community_id' => $community->id,
            'user_id' => $banned->id,
            'banned_by' => $owner->id,
            'reason' => 'Spam',
        ]);

        $post = Post::create([
            'user_id' => $author->id,
            'community_id' => $community->id,
            'title' => 'Closeable Poll',
            'status' => 'approved',
        ]);
        $poll = $post->poll()->create(['allow_multiple' => false]);
        $opt1 = $poll->options()->create(['label' => 'Yes', 'position' => 0]);
        $poll->options()->create(['label' => 'No', 'position' => 1]);

        // Guest cannot vote
        $this->postJson(route('polls.vote', $poll), ['option_ids' => [$opt1->id]])
            ->assertUnauthorized();

        // Banned user cannot vote
        $this->actingAs($banned)
            ->postJson(route('polls.vote', $poll), ['option_ids' => [$opt1->id]])
            ->assertForbidden();

        // Random member cannot close
        $this->actingAs($other)
            ->postJson(route('polls.close', $poll))
            ->assertForbidden();

        // Mod with delete_posts can close
        $this->actingAs($mod)
            ->postJson(route('polls.close', $poll))
            ->assertOk()
            ->assertJsonPath('is_closed', true);

        // Closed poll rejects votes
        $this->actingAs($other)
            ->postJson(route('polls.vote', $poll), ['option_ids' => [$opt1->id]])
            ->assertUnprocessable();

        // Expired poll rejects votes
        $expiredPost = Post::create([
            'user_id' => $author->id,
            'community_id' => $community->id,
            'title' => 'Expired Poll',
            'status' => 'approved',
        ]);
        $expiredPoll = $expiredPost->poll()->create([
            'allow_multiple' => false,
            'closes_at' => now()->subMinute(),
        ]);
        $expOpt = $expiredPoll->options()->create(['label' => 'Late', 'position' => 0]);
        $expiredPoll->options()->create(['label' => 'Never', 'position' => 1]);

        $this->actingAs($other)
            ->postJson(route('polls.vote', $expiredPoll), ['option_ids' => [$expOpt->id]])
            ->assertUnprocessable();

        // Developer sudo close logs audit
        $dev = User::factory()->create(['is_developer' => true]);
        $devPost = Post::create([
            'user_id' => $author->id,
            'community_id' => $community->id,
            'title' => 'Dev Close Poll',
            'status' => 'approved',
        ]);
        $devPoll = $devPost->poll()->create(['allow_multiple' => false]);
        $devPoll->options()->create(['label' => 'X', 'position' => 0]);
        $devPoll->options()->create(['label' => 'Y', 'position' => 1]);

        $this->actingAs($dev)
            ->postJson(route('polls.close', $devPoll))
            ->assertOk()
            ->assertJsonPath('is_closed', true);

        $this->assertDatabaseHas('developer_audit_logs', [
            'actor_id' => $dev->id,
            'action' => 'sudo.poll.closed',
            'target_id' => $devPoll->id,
        ]);
    }

    public function test_poll_content_moderation_blocks_disallowed_keywords(): void
    {
        config(['moderation.blocked_keywords' => ['forbiddenword']]);

        $user = User::factory()->create();
        $community = $this->createCommunity($user);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Clean Title',
                'include_poll' => '1',
                'poll_options' => ['Clean option', 'Contains forbiddenword here'],
            ])
            ->assertSessionHasErrors('poll');
    }

    public function test_poll_renders_in_feeds_and_post_detail(): void
    {
        $user = User::factory()->create();
        $community = $this->createCommunity($user);

        $post = Post::create([
            'user_id' => $user->id,
            'community_id' => $community->id,
            'title' => 'Feed Poll Post',
            'status' => 'approved',
        ]);
        $poll = $post->poll()->create(['question' => 'Best season?', 'allow_multiple' => false]);
        $poll->options()->create(['label' => 'Spring', 'position' => 0]);
        $poll->options()->create(['label' => 'Autumn', 'position' => 1]);

        $this->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Best season?')
            ->assertSee('Spring');

        $this->get(route('home', ['view' => 'card']))
            ->assertOk()
            ->assertSee('Best season?');

        $this->get(route('communities.show', [$community, 'view' => 'compact']))
            ->assertOk()
            ->assertSee('Poll · 0 votes · Open');
    }
}
