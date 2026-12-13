<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Community;
use App\Models\CommunityBan;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilesBannersAndHoverCardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_upload_and_remove_avatar_banner_and_bio_via_profile_and_quick_media(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'bio' => 'Stargazer & photographer.',
                'avatar' => UploadedFile::fake()->image('avatar.jpg', 800, 600),
                'banner' => UploadedFile::fake()->image('banner.jpg', 1800, 700),
            ])
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertSame('Stargazer & photographer.', $user->bio);
        $this->assertNotNull($user->avatar);
        $this->assertNotNull($user->banner);
        Storage::disk('public')->assertExists($user->avatar);
        Storage::disk('public')->assertExists($user->banner);

        $oldAvatar = $user->avatar;
        $oldBanner = $user->banner;

        // Quick media replace via /profile/media deletes old files
        $this->actingAs($user)
            ->post(route('profile.media.update'), [
                'avatar' => UploadedFile::fake()->image('avatar2.png', 500, 500),
                'remove_banner' => '1',
            ])
            ->assertRedirect();

        $user->refresh();
        Storage::disk('public')->assertMissing($oldAvatar);
        Storage::disk('public')->assertMissing($oldBanner);
        Storage::disk('public')->assertExists($user->avatar);
        $this->assertNull($user->banner);
    }

    public function test_community_admin_can_upload_and_remove_avatar_and_banner_while_regular_user_gets_403(): void
    {
        Storage::fake('public');

        $creator = User::factory()->create();
        $member = User::factory()->create();

        $this->actingAs($creator)
            ->post(route('communities.store'), [
                'name' => 'Cosmic Arts',
                'description' => 'Space art & design',
                'avatar' => UploadedFile::fake()->image('comm_avatar.jpg', 600, 600),
                'banner' => UploadedFile::fake()->image('comm_banner.jpg', 1600, 500),
            ])
            ->assertRedirect();

        $community = Community::where('slug', 'cosmic-arts')->firstOrFail();
        $community->members()->attach($member->id, ['role' => 'user']);

        Storage::disk('public')->assertExists($community->avatar);
        Storage::disk('public')->assertExists($community->banner);

        // Regular member cannot update community media or settings
        $this->actingAs($member)
            ->post(route('communities.media.update', $community), [
                'avatar' => UploadedFile::fake()->image('nope.jpg', 300, 300),
            ])
            ->assertForbidden();

        // Redesigned community page displays uploaded banner & avatar
        $this->actingAs($creator)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee($community->banner_url, false)
            ->assertSee($community->avatar_url, false)
            ->assertSee('Edit Banner / Avatar');

        // Admin removes avatar via settings
        $oldAvatar = $community->avatar;
        $this->actingAs($creator)
            ->put(route('communities.settings.update', $community), [
                'description' => 'Updated desc',
                'visibility' => 'public',
                'remove_avatar' => '1',
            ])
            ->assertRedirect();

        $community->refresh();
        Storage::disk('public')->assertMissing($oldAvatar);
        $this->assertNull($community->avatar);
    }

    public function test_public_user_profile_shows_cake_day_karma_public_posts_and_shared_private_posts_only(): void
    {
        $author = User::factory()->create([
            'name' => 'Nova Author',
            'username' => 'nova-author',
            'bio' => 'Mapping constellations.',
        ]);
        $sharedMember = User::factory()->create();
        $outsider = User::factory()->create();
        $bannedMember = User::factory()->create();

        $publicCommunity = Community::create([
            'name' => 'Open Skies',
            'slug' => 'open-skies',
            'visibility' => 'public',
            'creator_id' => $author->id,
        ]);
        $privateCommunity = Community::create([
            'name' => 'Secret Lab',
            'slug' => 'secret-lab',
            'visibility' => 'private',
            'creator_id' => $author->id,
        ]);
        $privateCommunity->members()->attach($sharedMember->id, ['role' => 'user']);
        CommunityBan::create([
            'community_id' => $privateCommunity->id,
            'user_id' => $bannedMember->id,
            'banned_by' => $author->id,
            'reason' => 'Banned',
        ]);

        $publicPost = Post::create([
            'user_id' => $author->id,
            'community_id' => $publicCommunity->id,
            'title' => 'Public Comet Note',
            'body' => 'Visible to all.',
            'status' => 'approved',
        ]);
        $publicPost->forceFill(['score' => 5])->save();

        $privatePost = Post::create([
            'user_id' => $author->id,
            'community_id' => $privateCommunity->id,
            'title' => 'Private Telescope Log',
            'body' => 'Members only.',
            'status' => 'approved',
        ]);
        Comment::create([
            'user_id' => $author->id,
            'post_id' => $publicPost->id,
            'body' => 'Self note',
        ])->forceFill(['score' => 3])->save();

        // Guest sees public post, Cake Day, Karma, bio, but NOT private post
        $this->get(route('users.show', $author))
            ->assertOk()
            ->assertSee('Nova Author')
            ->assertSee('@nova-author')
            ->assertSee('Mapping constellations.')
            ->assertSee('Cake Day')
            ->assertSee($author->created_at->format('M j, Y'))
            ->assertSee('Public Comet Note')
            ->assertDontSee('Private Telescope Log');

        // Outsider & banned user do NOT see private post
        $this->actingAs($outsider)
            ->get(route('users.show', $author))
            ->assertOk()
            ->assertSee('Public Comet Note')
            ->assertDontSee('Private Telescope Log');

        $this->actingAs($bannedMember)
            ->get(route('users.show', $author))
            ->assertOk()
            ->assertSee('Public Comet Note')
            ->assertDontSee('Private Telescope Log');

        // Shared private community member sees BOTH public and private posts
        $this->actingAs($sharedMember)
            ->get(route('users.show', $author))
            ->assertOk()
            ->assertSee('Public Comet Note')
            ->assertSee('Private Telescope Log');
    }

    public function test_hover_card_endpoints_and_ajax_join_leave_and_hover_attributes_in_feeds(): void
    {
        $creator = User::factory()->create([
            'name' => 'Sky Creator',
            'username' => 'sky-creator',
            'bio' => 'Founder of Night Watch.',
        ]);
        $visitor = User::factory()->create();

        $community = Community::create([
            'name' => 'Night Watch',
            'slug' => 'night-watch',
            'description' => 'Late night observations.',
            'visibility' => 'public',
            'creator_id' => $creator->id,
        ]);
        $community->members()->attach($creator->id, ['role' => 'admin']);

        $post = Post::create([
            'user_id' => $creator->id,
            'community_id' => $community->id,
            'title' => 'Meteor Shower',
            'body' => 'Peak at 2am.',
            'status' => 'approved',
        ]);

        // Community hover endpoint
        $this->actingAs($visitor)
            ->getJson(route('hover.community', $community))
            ->assertOk()
            ->assertJsonPath('name', 'Night Watch')
            ->assertJsonPath('visibility', 'public')
            ->assertJsonPath('members_count', 1)
            ->assertJsonPath('is_member', false);

        // AJAX Join & Leave
        $this->actingAs($visitor)
            ->postJson(route('communities.join', $community))
            ->assertOk()
            ->assertJsonPath('is_member', true)
            ->assertJsonPath('members_count', 2);

        $this->actingAs($visitor)
            ->deleteJson(route('communities.leave', $community))
            ->assertOk()
            ->assertJsonPath('is_member', false)
            ->assertJsonPath('members_count', 1);

        // User hover endpoint
        $this->actingAs($visitor)
            ->getJson(route('hover.user', $creator))
            ->assertOk()
            ->assertJsonPath('name', 'Sky Creator')
            ->assertJsonPath('username', 'sky-creator')
            ->assertJsonPath('bio', 'Founder of Night Watch.')
            ->assertJsonPath('joined_date', $creator->created_at->format('M j, Y'))
            ->assertJsonPath('posts_count', 1);

        // Homepage & Post detail render hover triggers and global #hoverCard container
        $this->actingAs($visitor)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('id="hoverCard"', false)
            ->assertSee('data-hover-community="night-watch"', false)
            ->assertSee('data-hover-user="sky-creator"', false)
            ->assertSee(route('users.show', $creator), false);
    }

    public function test_avatars_and_banners_are_optimized_to_256x256_and_1200x300_webp_and_reject_oversized_uploads(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.media.update'), [
                'avatar' => UploadedFile::fake()->image('huge_avatar.jpg', 900, 700),
                'banner' => UploadedFile::fake()->image('huge_banner.jpg', 1800, 700),
            ])
            ->assertRedirect();

        $user->refresh();
        $avatarInfo = getimagesizefromstring(Storage::disk('public')->get($user->avatar));
        $bannerInfo = getimagesizefromstring(Storage::disk('public')->get($user->banner));

        $this->assertSame(256, $avatarInfo[0]);
        $this->assertSame(256, $avatarInfo[1]);
        $this->assertSame(IMAGETYPE_WEBP, $avatarInfo[2]);

        $this->assertSame(1200, $bannerInfo[0]);
        $this->assertSame(300, $bannerInfo[1]);
        $this->assertSame(IMAGETYPE_WEBP, $bannerInfo[2]);

        // Over 2 MB upload is rejected
        $this->actingAs($user)
            ->post(route('profile.media.update'), [
                'avatar' => UploadedFile::fake()->create('too_big.jpg', 2500, 'image/jpeg'),
            ])
            ->assertSessionHasErrors('avatar');
    }

    public function test_images_cleanup_prunes_orphan_avatars_and_banners_while_keeping_active_ones(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $this->actingAs($user)
            ->post(route('profile.media.update'), [
                'avatar' => UploadedFile::fake()->image('keep_avatar.jpg', 300, 300),
                'banner' => UploadedFile::fake()->image('keep_banner.jpg', 1200, 300),
            ])
            ->assertRedirect();
        $user->refresh();

        $orphanAvatar = 'avatars/users/'.$user->id.'/orphan_avatar.webp';
        $orphanBanner = 'banners/users/'.$user->id.'/orphan_banner.webp';
        Storage::disk('public')->put($orphanAvatar, 'orphan-avatar');
        Storage::disk('public')->put($orphanBanner, 'orphan-banner');

        $this->artisan('images:cleanup')
            ->assertExitCode(0);

        Storage::disk('public')->assertExists($user->avatar);
        Storage::disk('public')->assertExists($user->banner);
        Storage::disk('public')->assertMissing($orphanAvatar);
        Storage::disk('public')->assertMissing($orphanBanner);
    }

    public function test_cropper_modal_and_optimal_size_hints_render_on_all_upload_forms(): void
    {
        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Crop Check',
            'slug' => 'crop-check',
            'creator_id' => $user->id,
        ]);
        $community->members()->attach($user->id, ['role' => 'admin']);

        foreach ([
            route('profile.edit'),
            route('users.show', $user),
            route('communities.show', $community),
            route('communities.manage', [$community, 'tab' => 'settings']),
            route('communities.create'),
        ] as $url) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('id="mediaCropperModal"', false)
                ->assertSee('id="mediaCropperZoom"', false)
                ->assertSee('id="mediaCropperRotateLeft"', false)
                ->assertSee('id="mediaCropperRotateRight"', false)
                ->assertSee('id="mediaCropperReset"', false)
                ->assertSee('256×256')
                ->assertSee('1200×300');
        }
    }
}
