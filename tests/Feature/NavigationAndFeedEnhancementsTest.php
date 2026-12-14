<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\CommunityBan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationAndFeedEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $name, string $username): User
    {
        return User::factory()->create([
            'name' => $name,
            'username' => $username,
        ]);
    }

    private function makeCommunity(User $creator, string $name, string $visibility = 'public'): Community
    {
        $community = Community::create([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'description' => 'Test space',
            'creator_id' => $creator->id,
            'visibility' => $visibility,
            'require_post_approval' => false,
        ]);
        $community->members()->attach($creator->id, ['role' => 'admin']);

        return $community;
    }

    public function test_home_followed_feed_filters_to_joined_and_created_communities_only(): void
    {
        $creator = $this->makeUser('Creator', 'creator_one');
        $reader = $this->makeUser('Reader', 'reader_one');

        $joinedCommunity = $this->makeCommunity($creator, 'JoinedSpace', 'public');
        $joinedCommunity->members()->attach($reader->id, ['role' => 'user']);

        $unjoinedCommunity = $this->makeCommunity($creator, 'UnjoinedSpace', 'public');

        $bannedCommunity = $this->makeCommunity($creator, 'BannedSpace', 'public');
        $bannedCommunity->members()->attach($reader->id, ['role' => 'user']);
        CommunityBan::create([
            'community_id' => $bannedCommunity->id,
            'user_id' => $reader->id,
            'banned_by' => $creator->id,
            'reason' => 'Test ban',
        ]);

        $joinedCommunity->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Followed Post Title',
            'body' => 'Visible in followed',
            'status' => 'approved',
        ]);

        $unjoinedCommunity->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Unjoined Post Title',
            'body' => 'Hidden in followed',
            'status' => 'approved',
        ]);

        $bannedCommunity->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Banned Post Title',
            'body' => 'Hidden because banned',
            'status' => 'approved',
        ]);

        // Latest shows unjoined + joined
        $this->actingAs($reader)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Followed')
            ->assertSee('Followed Post Title')
            ->assertSee('Unjoined Post Title');

        // Followed shows ONLY joined (non-banned)
        $this->actingAs($reader)
            ->get(route('home', ['feed' => 'followed', 'view' => 'card']))
            ->assertOk()
            ->assertSee('Followed Post Title')
            ->assertDontSee('Unjoined Post Title')
            ->assertDontSee('Banned Post Title');

        // User with no followed communities sees friendly empty state
        $loner = $this->makeUser('Loner', 'loner_one');
        $this->actingAs($loner)
            ->get(route('home', ['feed' => 'followed']))
            ->assertOk()
            ->assertSee("You haven't followed any communities yet.")
            ->assertSee('Explore Communities');

        // Guest requesting ?feed=followed falls back to Latest
        auth()->logout();
        $this->get(route('home', ['feed' => 'followed']))
            ->assertOk()
            ->assertSee('Unjoined Post Title');
    }

    public function test_post_back_button_adapts_to_previous_page_and_persists_across_comments(): void
    {
        $user = $this->makeUser('Author', 'author_one');
        $community = $this->makeCommunity($user, 'AstroClub', 'public');
        $post = $community->posts()->create([
            'user_id' => $user->id,
            'title' => 'Telescope Tips',
            'body' => 'Use a sturdy mount.',
            'status' => 'approved',
        ]);

        // From Home (?feed=followed)
        $this->actingAs($user)
            ->withHeader('Referer', 'http://localhost/?feed=followed')
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Back to Home')
            ->assertSee('href="/?feed=followed"', false);

        // Self-referer (e.g. after posting a comment) preserves original Back to Home
        $this->actingAs($user)
            ->withHeader('Referer', 'http://localhost/posts/'.$post->id)
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Back to Home')
            ->assertSee('href="/?feed=followed"', false);

        // From Community page
        $this->actingAs($user)
            ->withHeader('Referer', 'http://localhost/t/astroclub')
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Back to t/AstroClub')
            ->assertSee('href="/t/astroclub"', false);

        // From User Profile
        $this->actingAs($user)
            ->withHeader('Referer', 'http://localhost/u/author_one')
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Back to u/author_one')
            ->assertSee('href="/u/author_one"', false);

        // From Search
        $this->actingAs($user)
            ->withHeader('Referer', 'http://localhost/search?q=telescope')
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Back to Search')
            ->assertSee('href="/search?q=telescope"', false);

        // Untrusted external referer falls back safely to community
        $this->actingAs($user)
            ->withHeader('Referer', 'https://evil.example.com/phish')
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Back to t/AstroClub');
    }

    public function test_create_popup_and_global_submit_page_work_with_community_picker(): void
    {
        $creator = $this->makeUser('Creator', 'creator_two');
        $member = $this->makeUser('Member', 'member_two');

        $joined = $this->makeCommunity($creator, 'JoinedForum', 'public');
        $joined->members()->attach($member->id, ['role' => 'user']);

        $publicOther = $this->makeCommunity($creator, 'PublicForum', 'public');
        $privateUnjoined = $this->makeCommunity($creator, 'SecretForum', 'private');

        // Guests cannot access /submit
        $this->get(route('posts.create.global'))->assertRedirect(route('login'));

        // Navbar renders Create Post & Create Community inside #createDropdown
        $this->actingAs($member)
            ->get(route('communities.show', $joined))
            ->assertOk()
            ->assertSee('id="createDropdown"', false)
            ->assertSee('Create Post')
            ->assertSee('Create Community')
            ->assertSee(route('posts.create.global', ['community' => $joined->slug]), false);

        // /submit lists joined + public communities, hides unjoined private community
        $this->actingAs($member)
            ->get(route('posts.create.global', ['community' => $joined->slug]))
            ->assertOk()
            ->assertSee('t/JoinedForum')
            ->assertSee('t/PublicForum')
            ->assertDontSee('t/SecretForum');

        // Submitting via POST /submit creates post in chosen community
        $this->actingAs($member)
            ->post(route('posts.store.global'), [
                'community_id' => $publicOther->id,
                'title' => 'Global Submit Post',
                'body' => 'Posted from the global /submit page!',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('posts', [
            'community_id' => $publicOther->id,
            'user_id' => $member->id,
            'title' => 'Global Submit Post',
        ]);

        // Submitting to unjoined private community via /submit is forbidden
        $this->actingAs($member)
            ->post(route('posts.store.global'), [
                'community_id' => $privateUnjoined->id,
                'title' => 'Blocked Private Post',
                'body' => 'Should fail 403',
            ])
            ->assertForbidden();
    }
}
