<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $name, string $username, ?string $bio = null, bool $isDeveloper = false): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'username' => $username,
            'bio' => $bio,
        ]);

        if ($isDeveloper) {
            $user->forceFill(['is_developer' => true])->save();
        }

        return $user;
    }

    private function makeCommunity(User $creator, string $name, string $visibility = 'public', ?string $description = null): Community
    {
        $community = Community::create([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'description' => $description,
            'creator_id' => $creator->id,
            'visibility' => $visibility,
            'require_post_approval' => false,
        ]);
        $community->members()->attach($creator->id, ['role' => 'admin']);

        return $community;
    }

    public function test_fuzzy_search_matches_typos_and_partial_prefixes_across_entities(): void
    {
        $creator = $this->makeUser('John Doe', 'john_doe', 'Astrophotography enthusiast');
        $astronomy = $this->makeCommunity($creator, 'Astronomy', 'public', 'Stargazing and deep sky');
        $this->makeCommunity($creator, 'StarGazers', 'public', 'Night sky club');

        $astronomy->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Best Telescope Guide',
            'body' => 'Refractors and Dobsonians for beginners',
            'status' => 'approved',
        ]);

        // Typo tolerance via pg_trgm: astrnomy -> Astronomy
        $this->getJson(route('search.suggest', ['q' => 'astrnomy']))
            ->assertOk()
            ->assertJsonPath('communities.0.name', 'Astronomy');

        // Typo tolerance on users: johndoe -> john_doe
        $this->getJson(route('search.suggest', ['q' => 'johndoe']))
            ->assertOk()
            ->assertJsonPath('users.0.username', 'john_doe');

        // Typo tolerance on posts: telescpe -> Best Telescope Guide
        $this->getJson(route('search.suggest', ['q' => 'telescpe']))
            ->assertOk()
            ->assertJsonPath('posts.0.title', 'Best Telescope Guide');

        // Short 2-char prefix search: st -> StarGazers
        $this->getJson(route('search.suggest', ['q' => 'st']))
            ->assertOk()
            ->assertJsonPath('communities.0.name', 'StarGazers');

        // Wildcard characters are escaped and do not match everything
        $this->getJson(route('search.suggest', ['q' => '%%']))
            ->assertOk()
            ->assertJsonCount(0, 'communities')
            ->assertJsonCount(0, 'users')
            ->assertJsonCount(0, 'posts');
    }

    public function test_prefix_shortcuts_narrow_scope_and_default_search_tab(): void
    {
        $alice = $this->makeUser('Alice Star', 'alice_star');
        $starClub = $this->makeCommunity($alice, 'StarClub', 'public', 'All about stars');
        $starClub->posts()->create([
            'user_id' => $alice->id,
            'title' => 'Starlight Post',
            'body' => 'Star content',
            'status' => 'approved',
        ]);

        // t/ narrows suggest to communities only
        $this->getJson(route('search.suggest', ['q' => 't/star']))
            ->assertOk()
            ->assertJsonPath('scope', 'communities')
            ->assertJsonCount(1, 'communities')
            ->assertJsonCount(0, 'users')
            ->assertJsonCount(0, 'posts');

        // @ narrows suggest to users only
        $this->getJson(route('search.suggest', ['q' => '@alice']))
            ->assertOk()
            ->assertJsonPath('scope', 'users')
            ->assertJsonCount(0, 'communities')
            ->assertJsonCount(1, 'users')
            ->assertJsonCount(0, 'posts');

        // u/ narrows /search to Users tab by default
        $this->get(route('search.index', ['q' => 'u/alice']))
            ->assertOk()
            ->assertSee('u/alice_star');
    }

    public function test_ranking_prefers_exact_over_prefix_over_fuzzy(): void
    {
        $creator = $this->makeUser('Owner', 'owner_user');
        $this->makeCommunity($creator, 'Starsky', 'public');
        $this->makeCommunity($creator, 'Starlight', 'public');
        $this->makeCommunity($creator, 'Star', 'public');

        $response = $this->getJson(route('search.suggest', ['q' => 'star']))->assertOk();

        $names = collect($response->json('communities'))->pluck('name')->all();
        $this->assertSame('Star', $names[0]);
    }

    public function test_visibility_rules_for_private_communities_unapproved_posts_and_site_banned_users(): void
    {
        $creator = $this->makeUser('Creator', 'creator_one');
        $member = $this->makeUser('Member', 'member_one');
        $outsider = $this->makeUser('Outsider', 'outsider_one');
        $dev = $this->makeUser('Dev', 'dev_one', isDeveloper: true);

        $bannedUser = $this->makeUser('BannedTarget', 'banned_target');
        $bannedUser->forceFill([
            'site_banned_at' => now(),
            'site_ban_expires_at' => null,
            'site_ban_reason' => 'Spam',
        ])->save();

        $privateCommunity = $this->makeCommunity($creator, 'SecretObservatory', 'private', 'Members only');
        $privateCommunity->members()->attach($member->id, ['role' => 'user']);

        $privateCommunity->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Private Nebula Report',
            'body' => 'Confidential nebula observations',
            'status' => 'approved',
        ]);

        $publicCommunity = $this->makeCommunity($creator, 'PublicSky', 'public');
        $publicCommunity->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Pending Nebula Draft',
            'body' => 'Should never show',
            'status' => 'pending',
        ]);
        $publicCommunity->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Rejected Nebula Draft',
            'body' => 'Should never show',
            'status' => 'rejected',
        ]);

        // Outsider discovers private community by name, but NOT its private post
        $this->actingAs($outsider)
            ->getJson(route('search.suggest', ['q' => 'SecretObservatory']))
            ->assertOk()
            ->assertJsonPath('communities.0.name', 'SecretObservatory')
            ->assertJsonPath('communities.0.visibility', 'private');

        $this->actingAs($outsider)
            ->get(route('search.index', ['q' => 'Nebula']))
            ->assertOk()
            ->assertDontSee('Private Nebula Report')
            ->assertDontSee('Pending Nebula Draft')
            ->assertDontSee('Rejected Nebula Draft');

        // Member sees approved private post, still never pending/rejected
        $this->actingAs($member)
            ->get(route('search.index', ['q' => 'Nebula']))
            ->assertOk()
            ->assertSee('Private Nebula Report')
            ->assertDontSee('Pending Nebula Draft')
            ->assertDontSee('Rejected Nebula Draft');

        // Site-banned user is hidden from outsider, visible to Developer
        $this->actingAs($outsider)
            ->getJson(route('search.suggest', ['q' => 'banned_target']))
            ->assertOk()
            ->assertJsonCount(0, 'users');

        $this->actingAs($dev)
            ->getJson(route('search.suggest', ['q' => 'banned_target']))
            ->assertOk()
            ->assertJsonPath('users.0.username', 'banned_target')
            ->assertJsonPath('users.0.is_site_banned', true);

        // Developer badge flag included in suggest payload
        $this->getJson(route('search.suggest', ['q' => 'dev_one']))
            ->assertOk()
            ->assertJsonPath('users.0.is_developer', true);
    }

    public function test_empty_query_returns_clean_responses(): void
    {
        $this->get(route('search.index'))
            ->assertOk()
            ->assertSee('Search Twinkle Little Star');

        $this->getJson(route('search.suggest', ['q' => '']))
            ->assertOk()
            ->assertJson([
                'term' => '',
                'communities' => [],
                'users' => [],
                'posts' => [],
            ]);
    }
}
