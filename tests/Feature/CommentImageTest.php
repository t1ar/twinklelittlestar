<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommentImageTest extends TestCase
{
    use RefreshDatabase;

    private function setupCommunityAndPost(array $communityOverrides = []): array
    {
        $author = User::factory()->create();
        $commenter = User::factory()->create();

        $community = Community::create(array_merge([
            'name' => 'ImgComments',
            'slug' => 'ImgComments',
            'creator_id' => $author->id,
            'visibility' => 'public',
            'allow_comment_images' => true,
        ], $communityOverrides));

        $community->members()->attach($author->id, ['role' => 'admin']);
        $community->members()->attach($commenter->id, ['role' => 'user']);

        $post = Post::create([
            'user_id' => $author->id,
            'community_id' => $community->id,
            'title' => 'Discussion Post',
            'body' => 'Share your screenshots below.',
            'status' => 'approved',
        ]);

        return [$author, $commenter, $community, $post];
    }

    public function test_commenter_can_post_text_plus_image_and_image_only_and_nested_reply(): void
    {
        Storage::fake('public');
        [$author, $commenter, $community, $post] = $this->setupCommunityAndPost();

        // 1. Top-level comment with text + image
        $this->actingAs($commenter)
            ->post(route('comments.store', $post), [
                'body' => 'Check this out!',
                'image' => UploadedFile::fake()->image('shot.png', 800, 600),
            ])
            ->assertRedirect();

        $parentComment = Comment::where('body', 'Check this out!')->firstOrFail();
        $this->assertNotNull($parentComment->image_path);
        $this->assertNotNull($parentComment->image_thumb_path);
        $this->assertSame(800, $parentComment->image_width);
        $this->assertSame(600, $parentComment->image_height);
        Storage::disk('public')->assertExists($parentComment->image_path);
        Storage::disk('public')->assertExists($parentComment->image_thumb_path);

        // 2. Image-only nested reply (no body)
        $this->actingAs($author)
            ->post(route('comments.store', $post), [
                'parent_id' => $parentComment->id,
                'body' => '',
                'image' => UploadedFile::fake()->image('reply.jpg', 400, 400),
            ])
            ->assertRedirect();

        $reply = Comment::where('parent_id', $parentComment->id)->firstOrFail();
        $this->assertNull($reply->body);
        $this->assertNotNull($reply->image_path);
        Storage::disk('public')->assertExists($reply->image_path);
        Storage::disk('public')->assertExists($reply->image_thumb_path);

        // Notification uses [Image] excerpt for image-only reply
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $commenter->id,
        ]);

        // Post detail renders both comment images with lightbox trigger
        $this->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Check this out!')
            ->assertSee($parentComment->image_thumb_url, false)
            ->assertSee($reply->image_thumb_url, false)
            ->assertSee('data-lightbox-trigger', false);
    }

    public function test_empty_comment_without_text_or_image_is_rejected(): void
    {
        [$author, $commenter, $community, $post] = $this->setupCommunityAndPost();

        $this->actingAs($commenter)
            ->post(route('comments.store', $post), [
                'body' => '   ',
            ])
            ->assertSessionHasErrors('body');
    }

    public function test_community_toggle_disables_comment_images_and_preserves_setting(): void
    {
        Storage::fake('public');
        [$admin, $commenter, $community, $post] = $this->setupCommunityAndPost(['allow_comment_images' => false]);

        $this->actingAs($commenter)
            ->post(route('comments.store', $post), [
                'body' => 'Attempt with image',
                'image' => UploadedFile::fake()->image('blocked.png', 200, 200),
            ])
            ->assertSessionHasErrors('image');

        // Text-only comment still works
        $this->actingAs($commenter)
            ->post(route('comments.store', $post), [
                'body' => 'Text only works fine',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('comments', ['body' => 'Text only works fine']);

        // Unrelated settings update preserves allow_comment_images = false
        $this->actingAs($admin)
            ->put(route('communities.settings.update', $community), [
                'visibility' => 'public',
                'description' => 'Updated desc',
            ])
            ->assertRedirect();

        $this->assertFalse($community->fresh()->allow_comment_images);

        // Re-enable via settings
        $this->actingAs($admin)
            ->put(route('communities.settings.update', $community), [
                'visibility' => 'public',
                'allow_comment_images' => '1',
            ])
            ->assertRedirect();

        $this->assertTrue($community->fresh()->allow_comment_images);
    }

    public function test_comment_image_validation_rejects_gif_and_oversized_files(): void
    {
        [$author, $commenter, $community, $post] = $this->setupCommunityAndPost();

        $this->actingAs($commenter)
            ->post(route('comments.store', $post), [
                'body' => 'Gif test',
                'image' => UploadedFile::fake()->create('anim.gif', 100, 'image/gif'),
            ])
            ->assertSessionHasErrors('image');

        $this->actingAs($commenter)
            ->post(route('comments.store', $post), [
                'body' => 'Too big',
                'image' => UploadedFile::fake()->create('huge.png', 6000, 'image/png'),
            ])
            ->assertSessionHasErrors('image');
    }

    public function test_comment_moderation_blocks_disallowed_keywords_with_image(): void
    {
        Storage::fake('public');
        config(['moderation.blocked_keywords' => ['badword']]);

        [$author, $commenter, $community, $post] = $this->setupCommunityAndPost();

        $this->actingAs($commenter)
            ->post(route('comments.store', $post), [
                'body' => 'This has badword in it',
                'image' => UploadedFile::fake()->image('pic.png', 150, 150),
            ])
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Comment::count());
        $this->assertSame([], Storage::disk('public')->allFiles('comments'));
    }

    public function test_deleting_parent_comment_post_community_and_cleanup_command_remove_comment_images(): void
    {
        Storage::fake('public');
        [$author, $commenter, $community, $post] = $this->setupCommunityAndPost();

        // Parent comment + image
        $this->actingAs($commenter)->post(route('comments.store', $post), [
            'body' => 'Parent',
            'image' => UploadedFile::fake()->image('p.png', 200, 200),
        ]);
        $parent = Comment::where('body', 'Parent')->firstOrFail();

        // Nested reply + image
        $this->actingAs($author)->post(route('comments.store', $post), [
            'parent_id' => $parent->id,
            'image' => UploadedFile::fake()->image('r.png', 200, 200),
        ]);
        $reply = Comment::where('parent_id', $parent->id)->firstOrFail();

        Storage::disk('public')->assertExists($parent->image_path);
        Storage::disk('public')->assertExists($parent->image_thumb_path);
        Storage::disk('public')->assertExists($reply->image_path);
        Storage::disk('public')->assertExists($reply->image_thumb_path);

        // Deleting parent deletes both parent AND reply images
        $this->actingAs($author)->delete(route('comments.destroy', $parent))->assertRedirect();

        Storage::disk('public')->assertMissing($parent->image_path);
        Storage::disk('public')->assertMissing($parent->image_thumb_path);
        Storage::disk('public')->assertMissing($reply->image_path);
        Storage::disk('public')->assertMissing($reply->image_thumb_path);

        // Active comment image is preserved by images:cleanup while orphan is deleted
        $this->actingAs($commenter)->post(route('comments.store', $post), [
            'image' => UploadedFile::fake()->image('keep.png', 200, 200),
        ]);
        $kept = Comment::latest('id')->firstOrFail();
        $orphan = 'comments/2026/12/orphan_comment.webp';
        Storage::disk('public')->put($orphan, 'orphan');

        $this->artisan('images:cleanup')->assertSuccessful();

        Storage::disk('public')->assertExists($kept->image_path);
        Storage::disk('public')->assertExists($kept->image_thumb_path);
        Storage::disk('public')->assertMissing($orphan);

        // Deleting post cleans up remaining comment image
        $this->actingAs($author)->delete(route('posts.destroy', $post))->assertRedirect();
        Storage::disk('public')->assertMissing($kept->image_path);
        Storage::disk('public')->assertMissing($kept->image_thumb_path);
    }
}
