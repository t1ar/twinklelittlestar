<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeedViewAndCarouselTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_feeds_render_compact_with_thumbnails_only_and_view_toggle(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Compact Test',
            'slug' => 'compact-test',
            'creator_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Compact Photo',
                'images' => [UploadedFile::fake()->image('compact.jpg', 1200, 900)],
            ])
            ->assertRedirect();

        $post = Post::firstOrFail();
        $image = PostImage::firstOrFail();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Compact')
            ->assertSee('Card')
            ->assertSee('data-lightbox-endpoint="'.route('posts.images', $post).'"', false)
            ->assertSee($image->thumb_url, false)
            ->assertDontSee($image->url, false);

        $this->actingAs($user)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('Compact')
            ->assertSee('Card')
            ->assertSee('data-lightbox-endpoint="'.route('posts.images', $post).'"', false)
            ->assertSee($image->thumb_url, false)
            ->assertDontSee($image->url, false);
    }

    public function test_switching_to_card_view_persists_across_pages_and_can_switch_back_to_compact(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Card Test',
            'slug' => 'card-test',
            'creator_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Card Photo Post',
                'body' => 'Body preview in card mode.',
                'url' => 'https://example.com/article',
                'images' => [UploadedFile::fake()->image('card.jpg', 1600, 900)],
            ])
            ->assertRedirect();

        $image = PostImage::firstOrFail();

        // Switch to card on home
        $this->actingAs($user)
            ->get(route('home', ['view' => 'card']))
            ->assertOk()
            ->assertSee('https://example.com/article')
            ->assertSee('Body preview in card mode.')
            ->assertSee($image->url, false)
            ->assertSee('data-lightbox-trigger', false);

        // Session remembers card on community feed without ?view=card
        $this->actingAs($user)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee($image->url, false)
            ->assertSee('data-lightbox-trigger', false);

        // Switch back to compact on community feed
        $this->actingAs($user)
            ->get(route('communities.show', [$community, 'view' => 'compact']))
            ->assertOk()
            ->assertDontSee($image->url, false)
            ->assertSee($image->thumb_url, false);

        // Session remembers compact on home
        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee($image->url, false)
            ->assertSee($image->thumb_url, false);
    }

    public function test_aspect_ratio_caps_at_one_to_one_for_portrait_and_preserves_landscape_and_multi_image_carousel(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Aspect Ratio',
            'slug' => 'aspect-ratio',
            'creator_id' => $user->id,
        ]);

        // Tall portrait image -> capped at 1.0000
        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Tall Portrait',
                'images' => [UploadedFile::fake()->image('tall.jpg', 600, 1200)],
            ])
            ->assertRedirect();

        $portraitPost = Post::where('title', 'Tall Portrait')->firstOrFail();

        $this->actingAs($user)
            ->get(route('posts.show', $portraitPost))
            ->assertOk()
            ->assertSee('aspect-ratio: 1.0000;', false)
            ->assertSee('object-contain', false);

        // Wide landscape multi-image post -> landscape ratio + carousel controls
        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Wide Gallery',
                'images' => [
                    UploadedFile::fake()->image('wide1.jpg', 1600, 900),
                    UploadedFile::fake()->image('wide2.jpg', 1600, 900),
                ],
            ])
            ->assertRedirect();

        $galleryPost = Post::where('title', 'Wide Gallery')->firstOrFail();

        $this->actingAs($user)
            ->get(route('posts.show', $galleryPost))
            ->assertOk()
            ->assertSee('aspect-ratio: 1.7778;', false)
            ->assertSee('1 / 2')
            ->assertSee('aria-label="Previous image"', false)
            ->assertSee('aria-label="Next image"', false)
            ->assertDontSee('target="_blank" rel="noopener noreferrer" class="block"', false);
    }

    public function test_post_images_endpoint_returns_ordered_images_and_enforces_visibility_and_approval(): void
    {
        Storage::fake('public');

        $creator = User::factory()->create();
        $outsider = User::factory()->create();

        $publicCommunity = Community::create([
            'name' => 'Public Gallery',
            'slug' => 'public-gallery',
            'visibility' => 'public',
            'creator_id' => $creator->id,
        ]);
        $privateCommunity = Community::create([
            'name' => 'Private Gallery',
            'slug' => 'private-gallery',
            'visibility' => 'private',
            'creator_id' => $creator->id,
        ]);

        $this->actingAs($creator)
            ->post(route('posts.store', $publicCommunity), [
                'title' => 'Public Multi',
                'images' => [
                    UploadedFile::fake()->image('a.jpg', 800, 600),
                    UploadedFile::fake()->image('b.jpg', 800, 600),
                ],
            ])
            ->assertRedirect();

        $publicPost = Post::where('title', 'Public Multi')->firstOrFail();
        $images = $publicPost->images()->get();

        // Guest can fetch public approved post images
        \Illuminate\Support\Facades\Auth::logout();
        $this->getJson(route('posts.images', $publicPost))
            ->assertOk()
            ->assertJsonCount(2, 'images')
            ->assertJsonPath('images.0.url', $images[0]->url)
            ->assertJsonPath('images.1.url', $images[1]->url);

        // Pending post -> 403 for outsider
        $pendingPost = Post::create([
            'user_id' => $creator->id,
            'community_id' => $publicCommunity->id,
            'title' => 'Pending Images',
            'body' => 'Waiting',
            'status' => 'pending',
        ]);
        $this->actingAs($outsider)
            ->getJson(route('posts.images', $pendingPost))
            ->assertForbidden();

        // Private community post -> 403 for outsider
        $privatePost = Post::create([
            'user_id' => $creator->id,
            'community_id' => $privateCommunity->id,
            'title' => 'Private Images',
            'body' => 'Secret',
            'status' => 'approved',
        ]);
        $this->actingAs($outsider)
            ->getJson(route('posts.images', $privatePost))
            ->assertForbidden();
    }

    public function test_global_lightbox_modal_has_overlay_close_and_carousel_controls(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="imageLightboxModal"', false)
            ->assertSee('id="imageLightboxPrev"', false)
            ->assertSee('id="imageLightboxNext"', false)
            ->assertSee('id="imageLightboxCounter"', false)
            ->assertSee('id="closeImageLightboxBtn"', false);
    }
}
