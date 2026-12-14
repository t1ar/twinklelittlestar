<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Post;
use App\Models\TierListItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TierListPostTest extends TestCase
{
    use RefreshDatabase;

    private function createCommunity(User $owner, array $overrides = []): Community
    {
        $community = Community::create(array_merge([
            'name' => 'TierClub',
            'slug' => 'TierClub',
            'creator_id' => $owner->id,
            'visibility' => 'public',
            'allow_polls' => true,
            'allow_tierlists' => true,
        ], $overrides));

        $community->members()->attach($owner->id, ['role' => 'admin']);

        return $community;
    }

    private function samplePayload(array $overrides = []): string
    {
        return json_encode(array_merge([
            'title' => 'My Ranking',
            'remixed_from_post_id' => null,
            'tiers' => [
                ['client_id' => 't_s', 'label' => 'S', 'color' => 'red'],
                ['client_id' => 't_a', 'label' => 'A', 'color' => 'orange'],
            ],
            'items' => [
                ['label' => 'Item One', 'tier_client_id' => 't_s', 'upload_key' => null, 'source_item_id' => null],
                ['label' => 'Item Two', 'tier_client_id' => null, 'upload_key' => null, 'source_item_id' => null],
            ],
        ], $overrides));
    }

    public function test_user_can_create_text_and_image_tier_list_and_combine_with_poll(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $community = $this->createCommunity($user);

        $payload = json_encode([
            'title' => 'Boss Tier List',
            'remixed_from_post_id' => null,
            'tiers' => [
                ['client_id' => 't1', 'label' => 'S', 'color' => 'red'],
                ['client_id' => 't2', 'label' => 'A', 'color' => 'amber'],
            ],
            'items' => [
                ['label' => 'Dragon', 'tier_client_id' => 't1', 'upload_key' => 'u1', 'source_item_id' => null],
                ['label' => 'Slime', 'tier_client_id' => 't2', 'upload_key' => null, 'source_item_id' => null],
            ],
        ]);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Boss Ranking + Poll',
                'include_poll' => '1',
                'poll_options' => ['Agree', 'Disagree'],
                'include_tierlist' => '1',
                'tierlist_payload' => $payload,
                'tierlist_images' => [
                    'u1' => UploadedFile::fake()->image('dragon.png', 600, 600),
                ],
            ])
            ->assertRedirect();

        $post = Post::where('title', 'Boss Ranking + Poll')->firstOrFail();
        $this->assertNotNull($post->poll);
        $this->assertNotNull($post->tierList);
        $this->assertSame('Boss Tier List', $post->tierList->title);
        $this->assertCount(2, $post->tierList->tiers);
        $this->assertCount(2, $post->tierList->items);

        $dragon = $post->tierList->items->firstWhere('label', 'Dragon');
        $this->assertNotNull($dragon->image_path);
        Storage::disk('public')->assertExists($dragon->image_path);
        $this->assertLessThanOrEqual(240, $dragon->width);
        $this->assertLessThanOrEqual(240, $dragon->height);
    }

    public function test_tier_list_validation_and_community_toggle(): void
    {
        $admin = User::factory()->create();
        $community = $this->createCommunity($admin, ['allow_tierlists' => false]);

        // Disabled in community
        $this->actingAs($admin)
            ->post(route('posts.store', $community), [
                'title' => 'Blocked Tier',
                'include_tierlist' => '1',
                'tierlist_payload' => $this->samplePayload(),
            ])
            ->assertSessionHasErrors('tierlist');

        $community->update(['allow_tierlists' => true]);

        // 0 ranked items
        $this->actingAs($admin)
            ->post(route('posts.store', $community), [
                'title' => 'No Ranked',
                'include_tierlist' => '1',
                'tierlist_payload' => $this->samplePayload([
                    'items' => [
                        ['label' => 'A', 'tier_client_id' => null],
                        ['label' => 'B', 'tier_client_id' => null],
                    ],
                ]),
            ])
            ->assertSessionHasErrors('tierlist');

        // Only 1 tier
        $this->actingAs($admin)
            ->post(route('posts.store', $community), [
                'title' => 'One Tier',
                'include_tierlist' => '1',
                'tierlist_payload' => $this->samplePayload([
                    'tiers' => [
                        ['client_id' => 't_s', 'label' => 'S', 'color' => 'red'],
                    ],
                ]),
            ])
            ->assertSessionHasErrors('tierlist');
    }

    public function test_tier_list_remix_copies_images_independently_and_survives_original_deletion(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $remixer = User::factory()->create();
        $community = $this->createCommunity($author);
        $community->members()->attach($remixer->id, ['role' => 'user']);

        // Create original tier list with an image tile
        $this->actingAs($author)
            ->post(route('posts.store', $community), [
                'title' => 'Original Tier List',
                'include_tierlist' => '1',
                'tierlist_payload' => json_encode([
                    'title' => 'Original',
                    'tiers' => [
                        ['client_id' => 't1', 'label' => 'S', 'color' => 'red'],
                        ['client_id' => 't2', 'label' => 'A', 'color' => 'blue'],
                    ],
                    'items' => [
                        ['label' => 'Hero', 'tier_client_id' => 't1', 'upload_key' => 'h1'],
                        ['label' => 'Villain', 'tier_client_id' => 't2', 'upload_key' => null],
                    ],
                ]),
                'tierlist_images' => [
                    'h1' => UploadedFile::fake()->image('hero.png', 300, 300),
                ],
            ])
            ->assertRedirect();

        $originalPost = Post::where('title', 'Original Tier List')->firstOrFail();
        $originalHeroItem = $originalPost->tierList->items->firstWhere('label', 'Hero');
        $originalPath = $originalHeroItem->image_path;
        Storage::disk('public')->assertExists($originalPath);

        // Open remix composer — items should be seeded in unranked pool
        $this->actingAs($remixer)
            ->get(route('posts.create', ['community' => $community, 'remix' => $originalPost->id]))
            ->assertOk()
            ->assertSee('Original Tier List');

        // Publish remix
        $this->actingAs($remixer)
            ->post(route('posts.store', $community), [
                'title' => 'My Remixed Tier List',
                'include_tierlist' => '1',
                'tierlist_payload' => json_encode([
                    'title' => 'Remixed',
                    'remixed_from_post_id' => $originalPost->id,
                    'tiers' => [
                        ['client_id' => 't1', 'label' => 'S', 'color' => 'red'],
                        ['client_id' => 't2', 'label' => 'A', 'color' => 'blue'],
                    ],
                    'items' => [
                        ['label' => 'Hero', 'tier_client_id' => 't2', 'source_item_id' => $originalHeroItem->id],
                        ['label' => 'Villain', 'tier_client_id' => 't1', 'source_item_id' => null],
                    ],
                ]),
            ])
            ->assertRedirect();

        $remixedPost = Post::where('title', 'My Remixed Tier List')->firstOrFail();
        $this->assertSame($originalPost->id, $remixedPost->tierList->remixed_from_post_id);

        $remixedHero = $remixedPost->tierList->items->firstWhere('label', 'Hero');
        $this->assertNotNull($remixedHero->image_path);
        $this->assertNotSame($originalPath, $remixedHero->image_path);
        Storage::disk('public')->assertExists($remixedHero->image_path);

        // Delete original post -> original file deleted, remixed file remains intact
        $this->actingAs($author)->delete(route('posts.destroy', $originalPost))->assertRedirect();

        Storage::disk('public')->assertMissing($originalPath);
        Storage::disk('public')->assertExists($remixedHero->image_path);
        $this->assertNull($remixedPost->tierList->fresh()->remixed_from_post_id);
    }

    public function test_remix_cannot_reference_private_unaccessible_post(): void
    {
        $privateOwner = User::factory()->create();
        $outsider = User::factory()->create();
        $privateComm = $this->createCommunity($privateOwner, [
            'name' => 'SecretClub',
            'slug' => 'SecretClub',
            'visibility' => 'private',
        ]);
        $publicComm = $this->createCommunity($outsider, [
            'name' => 'PublicClub',
            'slug' => 'PublicClub',
        ]);

        $secretPost = Post::create([
            'user_id' => $privateOwner->id,
            'community_id' => $privateComm->id,
            'title' => 'Secret Tier',
            'status' => 'approved',
        ]);
        $tl = $secretPost->tierList()->create(['title' => 'Secret']);
        $t1 = $tl->tiers()->create(['label' => 'S', 'color' => 'red', 'position' => 0]);
        $tl->tiers()->create(['label' => 'A', 'color' => 'blue', 'position' => 1]);
        $secretItem = $tl->items()->create([
            'tier_list_tier_id' => $t1->id,
            'label' => 'Hidden',
            'position' => 0,
        ]);
        $tl->items()->create(['label' => 'Other', 'position' => 1]);

        $this->actingAs($outsider)
            ->post(route('posts.store', $publicComm), [
                'title' => 'Steal Attempt',
                'include_tierlist' => '1',
                'tierlist_payload' => $this->samplePayload([
                    'remixed_from_post_id' => $secretPost->id,
                    'items' => [
                        ['label' => 'Hidden', 'tier_client_id' => 't_s', 'source_item_id' => $secretItem->id],
                        ['label' => 'Two', 'tier_client_id' => null],
                    ],
                ]),
            ])
            ->assertSessionHasErrors('tierlist');
    }

    public function test_images_cleanup_preserves_active_tierlist_tiles_and_deletes_orphans(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $community = $this->createCommunity($user);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Cleanup Check',
                'include_tierlist' => '1',
                'tierlist_payload' => json_encode([
                    'tiers' => [
                        ['client_id' => 't1', 'label' => 'S', 'color' => 'red'],
                        ['client_id' => 't2', 'label' => 'A', 'color' => 'blue'],
                    ],
                    'items' => [
                        ['label' => 'Keep', 'tier_client_id' => 't1', 'upload_key' => 'k1'],
                        ['label' => 'Text', 'tier_client_id' => 't2'],
                    ],
                ]),
                'tierlist_images' => [
                    'k1' => UploadedFile::fake()->image('keep.png', 200, 200),
                ],
            ])
            ->assertRedirect();

        $activePath = TierListItem::firstWhere('label', 'Keep')->image_path;
        $orphanPath = 'tierlists/2026/12/orphan_tile.webp';
        Storage::disk('public')->put($orphanPath, 'junk');

        $this->artisan('images:cleanup')->assertSuccessful();

        Storage::disk('public')->assertExists($activePath);
        Storage::disk('public')->assertMissing($orphanPath);
    }

    public function test_tier_list_renders_in_feeds_and_post_detail(): void
    {
        $user = User::factory()->create();
        $community = $this->createCommunity($user);

        $post = Post::create([
            'user_id' => $user->id,
            'community_id' => $community->id,
            'title' => 'Tier Feed Post',
            'status' => 'approved',
        ]);
        $tl = $post->tierList()->create(['title' => 'Snack Tiers']);
        $s = $tl->tiers()->create(['label' => 'S', 'color' => 'red', 'position' => 0]);
        $tl->tiers()->create(['label' => 'A', 'color' => 'orange', 'position' => 1]);
        $tl->items()->create(['tier_list_tier_id' => $s->id, 'label' => 'Chips', 'position' => 0]);
        $tl->items()->create(['label' => 'Pretzels', 'position' => 1]);

        $this->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Snack Tiers')
            ->assertSee('Chips')
            ->assertSee('Download PNG');

        $this->get(route('home', ['view' => 'card']))
            ->assertOk()
            ->assertSee('Snack Tiers');

        $this->get(route('communities.show', [$community, 'view' => 'compact']))
            ->assertOk()
            ->assertSee('Tier List · 2 items');
    }
}
