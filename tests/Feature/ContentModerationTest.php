<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\ModerationEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentModerationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $name = 'User', ?string $username = null, bool $isDeveloper = false): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'username' => $username ?? strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $name)).'_'.fake()->unique()->numberBetween(100, 9999),
        ]);

        if ($isDeveloper) {
            $user->forceFill(['is_developer' => true])->save();
        }

        return $user;
    }

    private function makeCommunity(User $creator, string $name = 'Safe Space'): Community
    {
        $community = Community::create([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'description' => 'Friendly space',
            'creator_id' => $creator->id,
            'visibility' => 'public',
            'require_post_approval' => false,
        ]);
        $community->members()->attach($creator->id, ['role' => 'admin']);

        return $community;
    }

    private function enableFakeOpenAi(array $resultOverride = []): void
    {
        config()->set('services.openai.api_key', 'sk-test-key');
        config()->set('moderation.driver', 'openai');

        $payload = array_merge([
            'flagged' => false,
            'categories' => [
                'sexual' => false,
                'violence' => false,
                'hate' => false,
            ],
            'category_scores' => [
                'sexual' => 0.001,
                'violence' => 0.002,
                'hate' => 0.001,
            ],
        ], $resultOverride);

        Http::fake([
            'https://api.openai.com/v1/moderations' => Http::response([
                'id' => 'modr-test-1',
                'model' => 'omni-moderation-latest',
                'results' => [$payload],
            ], 200),
        ]);
    }

    public function test_clean_multimodal_post_passes_openai_moderation_and_stores_images(): void
    {
        Storage::fake('public');
        $this->enableFakeOpenAi();

        $user = $this->makeUser('Stargazer');
        $community = $this->makeCommunity($user);
        $image = UploadedFile::fake()->image('nebula.png', 600, 400);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Orion Nebula Tonight',
                'body' => 'Clear skies from my backyard!',
                'images' => [$image],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('posts', [
            'title' => 'Orion Nebula Tonight',
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseCount('post_images', 1);
        $this->assertDatabaseCount('moderation_events', 0);

        Http::assertSent(function ($request) {
            $input = $request['input'] ?? [];

            return $request['model'] === 'omni-moderation-latest'
                && count($input) === 2
                && $input[0]['type'] === 'text'
                && $input[1]['type'] === 'image_url'
                && str_starts_with($input[1]['image_url']['url'], 'data:image/jpeg;base64,');
        });
    }

    public function test_flagged_post_text_and_images_are_blocked_before_db_or_disk_write(): void
    {
        Storage::fake('public');
        $this->enableFakeOpenAi([
            'flagged' => true,
            'categories' => [
                'sexual' => true,
                'violence' => false,
            ],
            'category_scores' => [
                'sexual' => 0.94,
                'violence' => 0.01,
            ],
        ]);

        $user = $this->makeUser('Poster');
        $community = $this->makeCommunity($user);
        $image = UploadedFile::fake()->image('unsafe.jpg', 400, 400);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Blocked Post',
                'body' => 'Inappropriate content',
                'images' => [$image],
            ])
            ->assertSessionHasErrors('images');

        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('post_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->assertDatabaseHas('moderation_events', [
            'user_id' => $user->id,
            'community_id' => $community->id,
            'content_type' => 'post',
            'driver' => 'openai',
            'decision' => 'blocked',
        ]);
    }

    public function test_flagged_comment_profile_and_community_uploads_are_blocked_before_saving(): void
    {
        Storage::fake('public');
        $this->enableFakeOpenAi([
            'flagged' => true,
            'categories' => ['violence' => true],
            'category_scores' => ['violence' => 0.89],
        ]);

        $user = $this->makeUser('Actor');
        $community = $this->makeCommunity($user);
        $post = $community->posts()->create([
            'user_id' => $user->id,
            'title' => 'Existing Post',
            'body' => 'Normal',
            'status' => 'approved',
        ]);

        // Blocked comment
        $this->actingAs($user)
            ->post(route('comments.store', $post), ['body' => 'Violent threat'])
            ->assertSessionHasErrors('body');
        $this->assertDatabaseCount('comments', 0);

        // Blocked profile avatar upload
        $this->actingAs($user)
            ->post(route('profile.media.update'), [
                'avatar' => UploadedFile::fake()->image('bad_avatar.png', 200, 200),
            ])
            ->assertSessionHasErrors('avatar');
        $this->assertNull($user->fresh()->avatar);
        $this->assertSame([], Storage::disk('public')->allFiles());

        // Blocked profile bio update
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'bio' => 'Violent bio',
            ])
            ->assertSessionHasErrors('bio');
        $this->assertNull($user->fresh()->bio);

        // Blocked community creation
        $this->actingAs($user)
            ->post(route('communities.store'), [
                'name' => 'ViolentClub',
                'description' => 'Bad description',
            ])
            ->assertSessionHasErrors('description');
        $this->assertDatabaseCount('communities', 1);

        // Blocked community banner upload
        $this->actingAs($user)
            ->post(route('communities.media.update', $community), [
                'banner' => UploadedFile::fake()->image('bad_banner.png', 800, 200),
            ])
            ->assertSessionHasErrors('avatar');
        $this->assertNull($community->fresh()->banner);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_local_keyword_blocklist_works_offline_and_respects_word_boundaries(): void
    {
        config()->set('services.openai.api_key', '');
        config()->set('moderation.driver', 'auto');
        config()->set('moderation.blocked_keywords', ['badword']);

        $user = $this->makeUser('Tester');
        $community = $this->makeCommunity($user);
        $post = $community->posts()->create([
            'user_id' => $user->id,
            'title' => 'Topic',
            'body' => 'Body',
            'status' => 'approved',
        ]);

        // Exact word is blocked
        $this->actingAs($user)
            ->post(route('comments.store', $post), ['body' => 'This has badword in it'])
            ->assertSessionHasErrors('body');
        $this->assertDatabaseCount('comments', 0);
        $this->assertDatabaseHas('moderation_events', [
            'driver' => 'local',
            'decision' => 'blocked',
        ]);

        // Substring inside another word is allowed
        $this->actingAs($user)
            ->post(route('comments.store', $post), ['body' => 'This has superbadwording in it'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertDatabaseCount('comments', 1);
    }

    public function test_api_failure_respects_fail_open_and_fail_closed_settings(): void
    {
        config()->set('services.openai.api_key', 'sk-test-key');
        config()->set('moderation.driver', 'openai');

        Http::fake([
            'https://api.openai.com/v1/moderations' => Http::response(['error' => 'Server Error'], 500),
        ]);

        $user = $this->makeUser('Poster');
        $community = $this->makeCommunity($user);

        // Default fail-open allows post and logs error_bypassed
        config()->set('moderation.fail_closed', false);
        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Allowed During Outage',
                'body' => 'Safe content',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('posts', ['title' => 'Allowed During Outage']);
        $this->assertDatabaseHas('moderation_events', ['decision' => 'error_bypassed']);

        // Fail-closed blocks post when API errors
        config()->set('moderation.fail_closed', true);
        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Blocked During Outage',
                'body' => 'Safe content',
            ])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseMissing('posts', ['title' => 'Blocked During Outage']);
    }

    public function test_dev_console_safety_tab_shows_events_to_developers_only(): void
    {
        $normal = $this->makeUser('Normal', 'normal_user');
        $dev = $this->makeUser('Dev', 'dev_user', isDeveloper: true);

        ModerationEvent::create([
            'user_id' => $normal->id,
            'content_type' => 'post',
            'driver' => 'openai',
            'decision' => 'blocked',
            'categories' => ['sexual'],
            'max_score' => 0.9123,
            'excerpt' => 'Blocked sample text',
        ]);

        $this->actingAs($normal)
            ->get(route('dev.index', ['tab' => 'safety']))
            ->assertForbidden();

        $this->actingAs($dev)
            ->get(route('dev.index', ['tab' => 'safety']))
            ->assertOk()
            ->assertSee('Automated Content Moderation Log')
            ->assertSee('Blocked sample text')
            ->assertSee('sexual');
    }

    public function test_default_harsh_keywords_and_obfuscated_variants_are_blocked_locally(): void
    {
        config()->set('services.openai.api_key', '');
        config()->set('moderation.driver', 'auto');
        config()->set('moderation.blocked_keywords', []);
        config()->set('moderation.use_default_blocked_keywords', true);

        $user = $this->makeUser('Tester');
        $community = $this->makeCommunity($user);
        $post = $community->posts()->create([
            'user_id' => $user->id,
            'title' => 'Topic',
            'body' => 'Body',
            'status' => 'approved',
        ]);

        // English & Indonesian harsh words + obfuscated forms (stretched letters, leetspeak, shortened, separators, asterisks)
        $badInputs = [
            'what the fuck',
            'dasar kontol',
            'fuuuuck this',
            'k0nt0l lu',
            'b4ngs4t!',
            'fck you',
            'stfu bro',
            'dasar kntl',
            'mmk lu',
            'bgst banget',
            'gblk ah',
            'jnck tenan',
            'ngntt lu',
            'anjg ni',
            'dasar 8angsat',
            '6oblok banget',
            'stop being a 8itch',
            'f.u.c.k this',
            'k-o-n-t-o-l',
            'b_a_n_g_s_a_t',
            'f u c k off',
            'f*ck this',
            'bull sh*t',
            'k*nt*l lu',
            'b*ngsat!',
        ];

        foreach ($badInputs as $badText) {
            $this->actingAs($user)
                ->post(route('comments.store', $post), ['body' => $badText])
                ->assertSessionHasErrors('body');
        }

        $this->assertDatabaseCount('comments', 0);

        // Clean text, math, and markdown formatting still pass
        foreach (['Everything about Pokemon is awesome!', '2*3 = 6 and ***bold*** text'] as $cleanText) {
            $this->actingAs($user)
                ->post(route('comments.store', $post), ['body' => $cleanText])
                ->assertSessionHasNoErrors()
                ->assertRedirect();
        }

        $this->assertDatabaseCount('comments', 2);
    }

    public function test_multi_image_submission_sends_one_image_per_openai_request_and_blocks_if_second_flagged(): void
    {
        Storage::fake('public');
        config()->set('services.openai.api_key', 'sk-test-key');
        config()->set('moderation.driver', 'openai');

        Http::fake([
            'https://api.openai.com/v1/moderations' => Http::sequence()
                ->push([
                    'id' => 'modr-1',
                    'model' => 'omni-moderation-latest',
                    'results' => [[
                        'flagged' => false,
                        'categories' => ['sexual' => false],
                        'category_scores' => ['sexual' => 0.01],
                    ]],
                ], 200)
                ->push([
                    'id' => 'modr-2',
                    'model' => 'omni-moderation-latest',
                    'results' => [[
                        'flagged' => true,
                        'categories' => ['sexual' => true],
                        'category_scores' => ['sexual' => 0.92],
                    ]],
                ], 200),
        ]);

        $user = $this->makeUser('Uploader');
        $community = $this->makeCommunity($user);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Two Images',
                'body' => 'Clean text here',
                'images' => [
                    UploadedFile::fake()->image('first.png', 200, 200),
                    UploadedFile::fake()->image('second.png', 200, 200),
                ],
            ])
            ->assertSessionHasErrors('images');

        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('post_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());

        Http::assertSentCount(2);

        $sent = Http::recorded();
        $this->assertCount(2, $sent[0][0]['input']);
        $this->assertSame('text', $sent[0][0]['input'][0]['type']);
        $this->assertSame('image_url', $sent[0][0]['input'][1]['type']);

        $this->assertCount(1, $sent[1][0]['input']);
        $this->assertSame('image_url', $sent[1][0]['input'][0]['type']);
    }
}
