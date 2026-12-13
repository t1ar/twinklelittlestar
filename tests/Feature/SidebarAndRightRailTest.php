<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SidebarAndRightRailTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_auth_left_sidebar_sections_and_topbar_nav_removal(): void
    {
        $creator = User::factory()->create();
        $joined = Community::create([
            'name' => 'Star Gazers',
            'slug' => 'star-gazers',
            'creator_id' => $creator->id,
        ]);
        $publicOther = Community::create([
            'name' => 'Nebula Club',
            'slug' => 'nebula-club',
            'creator_id' => $creator->id,
        ]);
        $privateHidden = Community::create([
            'name' => 'Secret Observatory',
            'slug' => 'secret-observatory',
            'visibility' => 'private',
            'creator_id' => $creator->id,
        ]);

        $member = User::factory()->create();
        $joined->members()->attach($member->id, ['role' => 'user']);

        // Guest sees Home, Explore, Recent, Popular Communities (public only), no Your Communities, no desktop topbar inline nav
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Explore')
            ->assertSee('Recent')
            ->assertSee('Popular Communities')
            ->assertSee('t/Star Gazers')
            ->assertSee('t/Nebula Club')
            ->assertDontSee('t/Secret Observatory')
            ->assertDontSee('Your Communities')
            ->assertDontSee('aria-label="Primary navigation"', false)
            ->assertSee('Recent Posts')
            ->assertSee('Posts you view will appear here.')
            ->assertDontSee('Community Guidelines');

        // Authenticated user sees Your Communities with their joined communities
        $this->actingAs($member)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Your Communities')
            ->assertSee('Create a community')
            ->assertSee('t/Star Gazers')
            ->assertDontSee('t/Secret Observatory');
    }

    public function test_visiting_community_and_post_records_recent_history_and_clear_routes_work(): void
    {
        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Cosmic Talk',
            'slug' => 'cosmic-talk',
            'description' => 'Deep space discussions.',
            'creator_id' => $user->id,
        ]);
        $post = Post::create([
            'user_id' => $user->id,
            'community_id' => $community->id,
            'title' => 'Comet Sighting Tonight',
            'body' => 'Look up at midnight.',
            'status' => 'approved',
        ]);

        // Visiting the post records both the post and its community in session
        $this->actingAs($user)
            ->get(route('posts.show', $post))
            ->assertOk()
            // Recent Posts card must NOT appear on post page
            ->assertDontSee('Recent Posts');

        // Homepage right rail shows the viewed post, and left sidebar Recent shows the community
        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Recent Posts')
            ->assertSee('Comet Sighting Tonight')
            ->assertSee('t/Cosmic Talk');

        // Clear recent posts
        $this->actingAs($user)
            ->delete(route('recent.posts.clear'))
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Posts you view will appear here.');

        // Clear recent communities
        $this->actingAs($user)
            ->delete(route('recent.communities.clear'))
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('No recent communities yet.');
    }

    public function test_private_community_revocation_and_deleted_post_are_filtered_from_recent_history(): void
    {
        $creator = User::factory()->create();
        $member = User::factory()->create();

        $privateCommunity = Community::create([
            'name' => 'VIP Lounge',
            'slug' => 'vip-lounge',
            'visibility' => 'private',
            'creator_id' => $creator->id,
        ]);
        $privateCommunity->members()->attach($member->id, ['role' => 'user']);

        $post = Post::create([
            'user_id' => $creator->id,
            'community_id' => $privateCommunity->id,
            'title' => 'Private Briefing',
            'body' => 'Members only.',
            'status' => 'approved',
        ]);

        // Member visits post -> recorded in session
        $this->actingAs($member)
            ->get(route('posts.show', $post))
            ->assertOk();

        // Remove member from private community
        $privateCommunity->members()->detach($member->id);

        // Neither the private community nor its post should appear in Recent lists anymore
        $this->actingAs($member)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('t/VIP Lounge')
            ->assertDontSee('Private Briefing');
    }

    public function test_post_and_community_right_rail_shows_metadata_members_online_and_join_action(): void
    {
        Cache::flush();

        $creator = User::factory()->create();
        $viewer = User::factory()->create();

        $community = Community::create([
            'name' => 'Lunar Base',
            'slug' => 'lunar-base',
            'description' => 'All about lunar habitats.',
            'visibility' => 'public',
            'creator_id' => $creator->id,
        ]);
        $community->members()->attach($creator->id, ['role' => 'admin']);

        $post = Post::create([
            'user_id' => $creator->id,
            'community_id' => $community->id,
            'title' => 'Crater Mapping Update',
            'body' => 'New elevation maps.',
            'status' => 'approved',
        ]);

        // Creator views community -> 1 online
        $this->actingAs($creator)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('All about lunar habitats.')
            ->assertSee('Public')
            ->assertSee('Members')
            ->assertSee('Online');

        // Viewer visits post -> 2 online, sees Join button, community name, description, Public badge
        $this->actingAs($viewer)
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('t/Lunar Base')
            ->assertSee('All about lunar habitats.')
            ->assertSee('Public')
            ->assertSee('Members')
            ->assertSee('Online')
            ->assertSee('Join');

        // Viewer joins directly from the post's community card
        $this->actingAs($viewer)
            ->post(route('communities.join', $community))
            ->assertRedirect();

        $this->assertTrue($community->fresh()->isMember($viewer));

        // Now post page shows Joined · Leave and 2 members
        $this->actingAs($viewer)
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Joined · Leave');
    }

    public function test_homepage_recent_posts_uses_thumbnail_only_and_never_full_image_url(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Astrophotography',
            'slug' => 'astrophotography',
            'creator_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Milky Way Core',
                'images' => [UploadedFile::fake()->image('milkyway.jpg', 1600, 900)],
            ])
            ->assertRedirect();

        $post = Post::firstOrFail();
        $image = PostImage::firstOrFail();

        // Visit post so it enters Recent Posts
        $this->actingAs($user)
            ->get(route('posts.show', $post))
            ->assertOk();

        // Homepage must render thumb_url and NEVER full url
        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Milky Way Core')
            ->assertSee($image->thumb_url, false)
            ->assertDontSee($image->url, false);
    }
}
