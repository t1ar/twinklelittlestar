<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\CommunityBan;
use App\Models\CommunityFlair;
use App\Models\CommunityRole;
use App\Models\Poll;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\User;
use App\Services\ContentModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PostEditTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $name = 'User', bool $isDeveloper = false): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'username' => strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $name)).'_'.fake()->unique()->numberBetween(100, 9999),
        ]);

        if ($isDeveloper) {
            $user->forceFill(['is_developer' => true])->save();
        }

        return $user;
    }

    private function makeCommunity(User $creator, string $name = 'EditSpace', bool $requireApproval = false): Community
    {
        $community = Community::create([
            'name' => $name,
            'slug' => $name,
            'description' => 'Test community',
            'creator_id' => $creator->id,
            'visibility' => 'public',
            'require_post_approval' => $requireApproval,
        ]);
        $community->members()->attach($creator->id, ['role' => 'admin']);

        return $community;
    }

    public function test_author_can_edit_title_body_url_flair_and_sees_edited_indicator(): void
    {
        $creator = $this->makeUser('Creator');
        $author = $this->makeUser('Author');
        $community = $this->makeCommunity($creator);
        $community->members()->attach($author->id, ['role' => 'user']);

        $flairA = CommunityFlair::create(['community_id' => $community->id, 'name' => 'News', 'color' => 'gold', 'position' => 0]);
        $flairB = CommunityFlair::create(['community_id' => $community->id, 'name' => 'Guide', 'color' => 'emerald', 'position' => 1]);

        $post = $community->posts()->create([
            'user_id' => $author->id,
            'flair_id' => $flairA->id,
            'title' => 'Original Title',
            'body' => 'Original body text',
            'url' => 'https://example.com/old',
            'status' => 'approved',
        ]);

        $this->actingAs($author)
            ->get(route('posts.edit', $post))
            ->assertOk()
            ->assertSee('Original Title')
            ->assertSee('Original body text');

        $this->actingAs($author)
            ->patch(route('posts.update', $post), [
                'title' => 'Updated Title',
                'body' => 'Updated body text',
                'url' => 'https://example.com/new',
                'flair_id' => $flairB->id,
            ])
            ->assertRedirect(route('posts.show', $post));

        $post->refresh();
        $this->assertSame('Updated Title', $post->title);
        $this->assertSame('Updated body text', $post->body);
        $this->assertSame('https://example.com/new', $post->url);
        $this->assertSame($flairB->id, $post->flair_id);
        $this->assertNotNull($post->edited_at);

        $this->actingAs($author)
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Updated Title')
            ->assertSee('Edited');

        $this->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('Updated Title')
            ->assertSee('Edited');
    }

    public function test_author_can_remove_and_add_images_within_limit(): void
    {
        Storage::fake('public');

        $creator = $this->makeUser('Creator');
        $author = $this->makeUser('Author');
        $community = $this->makeCommunity($creator);
        $community->members()->attach($author->id, ['role' => 'user']);

        $post = $community->posts()->create([
            'user_id' => $author->id,
            'title' => 'Photo Post',
            'body' => 'With photos',
            'status' => 'approved',
        ]);

        Storage::disk('public')->put('posts/old1.webp', 'old1');
        Storage::disk('public')->put('posts/old1_thumb.webp', 'old1t');
        Storage::disk('public')->put('posts/old2.webp', 'old2');
        Storage::disk('public')->put('posts/old2_thumb.webp', 'old2t');

        $img1 = PostImage::create([
            'post_id' => $post->id,
            'path' => 'posts/old1.webp',
            'thumb_path' => 'posts/old1_thumb.webp',
            'width' => 100,
            'height' => 100,
            'size_bytes' => 10,
            'position' => 0,
        ]);
        $img2 = PostImage::create([
            'post_id' => $post->id,
            'path' => 'posts/old2.webp',
            'thumb_path' => 'posts/old2_thumb.webp',
            'width' => 100,
            'height' => 100,
            'size_bytes' => 10,
            'position' => 1,
        ]);

        // Reject if total images would exceed max (4)
        $this->actingAs($author)
            ->patch(route('posts.update', $post), [
                'title' => 'Photo Post',
                'body' => 'Too many',
                'images' => [
                    UploadedFile::fake()->image('a.jpg', 200, 200),
                    UploadedFile::fake()->image('b.jpg', 200, 200),
                    UploadedFile::fake()->image('c.jpg', 200, 200),
                ],
            ])
            ->assertSessionHasErrors('images');

        // Remove img1, keep img2, add 1 new image
        $this->actingAs($author)
            ->patch(route('posts.update', $post), [
                'title' => 'Photo Post Updated',
                'body' => '',
                'remove_images' => [$img1->id],
                'images' => [
                    UploadedFile::fake()->image('new.jpg', 300, 300),
                ],
            ])
            ->assertRedirect(route('posts.show', $post));

        Storage::disk('public')->assertMissing('posts/old1.webp');
        Storage::disk('public')->assertMissing('posts/old1_thumb.webp');
        Storage::disk('public')->assertExists('posts/old2.webp');

        $images = $post->images()->get();
        $this->assertCount(2, $images);
        $this->assertSame($img2->id, $images[0]->id);
        $this->assertSame(0, $images[0]->position);
        $this->assertSame(1, $images[1]->position);
        Storage::disk('public')->assertExists($images[1]->path);
    }

    public function test_cannot_save_empty_post_without_body_url_images_poll_or_tierlist(): void
    {
        $creator = $this->makeUser('Creator');
        $community = $this->makeCommunity($creator);

        $post = $community->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Text Post',
            'body' => 'Some content',
            'status' => 'approved',
        ]);

        $this->actingAs($creator)
            ->patch(route('posts.update', $post), [
                'title' => 'Text Post',
                'body' => '',
                'url' => '',
            ])
            ->assertSessionHasErrors('body');

        // Poll post CAN clear body and url
        $pollPost = $community->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Poll Post',
            'body' => 'Optional context',
            'status' => 'approved',
        ]);
        Poll::create(['post_id' => $pollPost->id, 'question' => 'Pick one', 'allow_multiple' => false]);

        $this->actingAs($creator)
            ->patch(route('posts.update', $pollPost), [
                'title' => 'Poll Post Edited',
                'body' => '',
                'url' => '',
            ])
            ->assertRedirect(route('posts.show', $pollPost));

        $this->assertSame('Poll Post Edited', $pollPost->fresh()->title);
    }

    public function test_non_authors_and_banned_authors_cannot_edit_post(): void
    {
        $creator = $this->makeUser('Creator');
        $author = $this->makeUser('Author');
        $other = $this->makeUser('Other');
        $mod = $this->makeUser('Mod');
        $dev = $this->makeUser('Dev', isDeveloper: true);

        $community = $this->makeCommunity($creator);
        $community->members()->attach($author->id, ['role' => 'user']);
        $community->members()->attach($mod->id, ['role' => 'user']);
        $role = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Mod',
            'color' => 'gold',
            'delete_posts' => true,
        ]);
        $role->users()->attach($mod->id);

        $post = $community->posts()->create([
            'user_id' => $author->id,
            'title' => 'Author Post',
            'body' => 'Body',
            'status' => 'approved',
        ]);

        foreach ([$creator, $other, $mod, $dev] as $actor) {
            $this->actingAs($actor)->get(route('posts.edit', $post))->assertForbidden();
            $this->actingAs($actor)
                ->patch(route('posts.update', $post), ['title' => 'Hijack', 'body' => 'Hijacked'])
                ->assertForbidden();
        }

        // Banned author cannot edit
        CommunityBan::create([
            'community_id' => $community->id,
            'user_id' => $author->id,
            'banned_by' => $creator->id,
            'reason' => 'Spam',
        ]);

        $this->actingAs($author)->get(route('posts.edit', $post))->assertForbidden();
        $this->actingAs($author)
            ->patch(route('posts.update', $post), ['title' => 'Edited', 'body' => 'Edited'])
            ->assertForbidden();
    }

    public function test_approve_first_and_rejected_posts_reenter_pending_queue_unless_author_bypasses(): void
    {
        $creator = $this->makeUser('Creator');
        $author = $this->makeUser('Author');
        $community = $this->makeCommunity($creator, 'StrictSpace', requireApproval: true);
        $community->members()->attach($author->id, ['role' => 'user']);

        $approvedPost = $community->posts()->create([
            'user_id' => $author->id,
            'title' => 'Approved Post',
            'body' => 'Initial',
            'status' => 'approved',
            'reviewed_by' => $creator->id,
            'reviewed_at' => now()->subHour(),
        ]);

        $this->actingAs($author)
            ->patch(route('posts.update', $approvedPost), [
                'title' => 'Edited Approved Post',
                'body' => 'Changed',
            ])
            ->assertRedirect(route('posts.show', $approvedPost));

        $approvedPost->refresh();
        $this->assertSame('pending', $approvedPost->status);
        $this->assertNull($approvedPost->reviewed_by);
        $this->assertNull($approvedPost->reviewed_at);
        $this->assertSame(1, $creator->notifications()->count());

        // Rejected post resubmits to pending and clears rejection_reason
        $rejectedPost = $community->posts()->create([
            'user_id' => $author->id,
            'title' => 'Rejected Post',
            'body' => 'Fix me',
            'status' => 'rejected',
            'reviewed_by' => $creator->id,
            'reviewed_at' => now()->subMinutes(10),
            'rejection_reason' => 'Needs detail',
        ]);

        $this->actingAs($author)
            ->patch(route('posts.update', $rejectedPost), [
                'title' => 'Fixed Post',
                'body' => 'Added detail',
            ])
            ->assertRedirect(route('posts.show', $rejectedPost));

        $rejectedPost->refresh();
        $this->assertSame('pending', $rejectedPost->status);
        $this->assertNull($rejectedPost->rejection_reason);

        // Creator bypasses approval so edited post stays approved
        $creatorPost = $community->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Creator Post',
            'body' => 'Initial',
            'status' => 'approved',
        ]);

        $this->actingAs($creator)
            ->patch(route('posts.update', $creatorPost), [
                'title' => 'Creator Post Edited',
                'body' => 'Updated',
            ])
            ->assertRedirect(route('posts.show', $creatorPost));

        $this->assertSame('approved', $creatorPost->fresh()->status);
    }

    public function test_content_moderation_runs_on_post_edit(): void
    {
        $creator = $this->makeUser('Creator');
        $community = $this->makeCommunity($creator);
        $post = $community->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Safe Title',
            'body' => 'Safe body',
            'status' => 'approved',
        ]);

        $this->mock(ContentModerationService::class, function ($mock): void {
            $mock->shouldReceive('assertAllowed')
                ->once()
                ->andThrow(ValidationException::withMessages(['body' => 'Content blocked by safety moderation.']));
        });

        $this->actingAs($creator)
            ->patch(route('posts.update', $post), [
                'title' => 'Unsafe Title',
                'body' => 'Blocked body',
            ])
            ->assertSessionHasErrors('body');

        $this->assertSame('Safe Title', $post->fresh()->title);
    }

    public function test_edit_post_view_renders_clipboard_paste_composer_hooks(): void
    {
        $creator = $this->makeUser('Creator');
        $community = $this->makeCommunity($creator);
        $post = $community->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Editable Post',
            'body' => 'Body text',
            'status' => 'approved',
        ]);

        $this->actingAs($creator)
            ->get(route('posts.edit', $post))
            ->assertOk()
            ->assertSee('postImageComposer', false)
            ->assertSee('@paste.window="handleWindowPaste($event)"', false)
            ->assertSee('x-ref="fileInput"', false);
    }
}
