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

class PostImageUploadTest extends TestCase
{
    use RefreshDatabase;

    private function createUserAndCommunity(): array
    {
        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Photography',
            'slug' => 'photography',
            'creator_id' => $user->id,
        ]);

        return [$user, $community];
    }

    public function test_valid_upload_creates_files_and_rows(): void
    {
        Storage::fake('public');
        [$user, $community] = $this->createUserAndCommunity();

        $files = [
            UploadedFile::fake()->image('first.jpg', 2000, 1000),
            UploadedFile::fake()->image('second.png', 400, 300),
        ];

        $response = $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Photo post',
                'images' => $files,
            ]);

        $post = Post::firstOrFail();
        $response->assertRedirect(route('posts.show', $post));

        $images = $post->images()->get();
        $this->assertCount(2, $images);

        $first = $images[0];
        $this->assertSame(0, $first->position);
        $this->assertStringEndsWith('.webp', $first->path);
        $this->assertStringEndsWith('_thumb.webp', $first->thumb_path);
        $this->assertSame(1600, $first->width);
        $this->assertSame(800, $first->height);
        $this->assertGreaterThan(0, $first->size_bytes);

        $second = $images[1];
        $this->assertSame(1, $second->position);
        // Never upscaled
        $this->assertSame(400, $second->width);
        $this->assertSame(300, $second->height);

        Storage::disk('public')->assertExists($first->path);
        Storage::disk('public')->assertExists($first->thumb_path);
        Storage::disk('public')->assertExists($second->path);
        Storage::disk('public')->assertExists($second->thumb_path);
    }

    public function test_rejects_too_many_images(): void
    {
        Storage::fake('public');
        [$user, $community] = $this->createUserAndCommunity();

        $max = (int) config('images.max_per_post', 4);
        $files = [];
        for ($i = 0; $i < $max + 1; $i++) {
            $files[] = UploadedFile::fake()->image("img{$i}.jpg", 200, 200);
        }

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Too many images',
                'images' => $files,
            ])
            ->assertSessionHasErrors('images');

        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('post_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_rejects_too_large_image(): void
    {
        Storage::fake('public');
        [$user, $community] = $this->createUserAndCommunity();

        $tooLargeKb = (int) config('images.max_upload_kb', 5120) + 100;
        $file = UploadedFile::fake()->image('huge.jpg', 200, 200)->size($tooLargeKb);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Too large',
                'images' => [$file],
            ])
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('post_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_rejects_disallowed_file_types(): void
    {
        Storage::fake('public');
        [$user, $community] = $this->createUserAndCommunity();

        $gif = UploadedFile::fake()->image('anim.gif', 100, 100);
        $svg = UploadedFile::fake()->create('vector.svg', 10, 'image/svg+xml');

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'GIF post',
                'images' => [$gif],
            ])
            ->assertSessionHasErrors('images.0');

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'SVG post',
                'images' => [$svg],
            ])
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('post_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_rejects_image_exceeding_max_megapixels(): void
    {
        Storage::fake('public');
        config()->set('images.max_megapixels', 1);
        [$user, $community] = $this->createUserAndCommunity();

        // 1200 x 1000 = 1.2 MP > 1 MP limit
        $file = UploadedFile::fake()->image('dense.png', 1200, 1000);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'High megapixel post',
                'images' => [$file],
            ])
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('post_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_guest_cannot_upload_images(): void
    {
        Storage::fake('public');
        [, $community] = $this->createUserAndCommunity();

        $file = UploadedFile::fake()->image('guest.jpg', 200, 200);

        $this->post(route('posts.store', $community), [
            'title' => 'Guest post',
            'images' => [$file],
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('posts', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_deleting_post_removes_its_image_files(): void
    {
        Storage::fake('public');
        [$user, $community] = $this->createUserAndCommunity();

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Delete me',
                'images' => [UploadedFile::fake()->image('photo.jpg', 800, 600)],
            ]);

        $post = Post::firstOrFail();
        $image = $post->images()->firstOrFail();

        Storage::disk('public')->assertExists($image->path);
        Storage::disk('public')->assertExists($image->thumb_path);

        $this->actingAs($user)
            ->delete(route('posts.destroy', $post))
            ->assertRedirect(route('communities.show', $community));

        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('post_images', 0);
        Storage::disk('public')->assertMissing($image->path);
        Storage::disk('public')->assertMissing($image->thumb_path);
    }

    public function test_images_cleanup_command_deletes_only_orphan_files(): void
    {
        Storage::fake('public');
        [$user, $community] = $this->createUserAndCommunity();

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Keep me',
                'images' => [UploadedFile::fake()->image('keep.jpg', 600, 400)],
            ]);

        $image = PostImage::firstOrFail();
        $orphanPath = config('images.directory').'/2026/12/orphan_file.webp';
        Storage::disk('public')->put($orphanPath, 'orphan-bytes');

        $this->artisan('images:cleanup')
            ->assertSuccessful();

        Storage::disk('public')->assertMissing($orphanPath);
        Storage::disk('public')->assertExists($image->path);
        Storage::disk('public')->assertExists($image->thumb_path);
    }

    public function test_create_post_views_render_clipboard_paste_and_tierlist_composer_hooks(): void
    {
        [$user, $community] = $this->createUserAndCommunity();

        $this->actingAs($user)
            ->get(route('posts.create', $community))
            ->assertOk()
            ->assertSee('postImageComposer', false)
            ->assertSee('@paste.window="handleWindowPaste($event)"', false)
            ->assertSee('x-ref="fileInput"', false)
            ->assertSee('data-tierlist-builder', false)
            ->assertSee('@paste="handlePaste($event)"', false);

        $this->actingAs($user)
            ->get(route('posts.create.global'))
            ->assertOk()
            ->assertSee('postImageComposer', false)
            ->assertSee('@paste.window="handleWindowPaste($event)"', false)
            ->assertSee('x-ref="fileInput"', false)
            ->assertSee('data-tierlist-builder', false)
            ->assertSee('@paste="handlePaste($event)"', false);
    }
}
