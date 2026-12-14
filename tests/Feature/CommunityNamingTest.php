<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommunityNamingTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_community_preserves_pascal_case_name_and_slug(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('communities.store'), [
            'name' => 'ComName',
            'description' => 'Single-word community name',
        ]);

        $community = Community::where('slug', 'ComName')->firstOrFail();
        $response->assertRedirect(route('communities.show', $community));

        $this->assertSame('ComName', $community->name);
        $this->assertSame('ComName', $community->slug);
        $this->assertSame('/t/ComName', parse_url(route('communities.show', $community), PHP_URL_PATH));
    }

    public function test_community_name_allows_underscores_and_numbers(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('communities.store'), [
            'name' => 'Laravel_13',
        ])->assertRedirect();

        $this->actingAs($user)->post(route('communities.store'), [
            'name' => '2026Stars',
        ])->assertRedirect();

        $this->assertDatabaseHas('communities', ['name' => 'Laravel_13', 'slug' => 'Laravel_13']);
        $this->assertDatabaseHas('communities', ['name' => '2026Stars', 'slug' => '2026Stars']);
    }

    public function test_community_name_rejects_spaces_hyphens_leading_underscore_and_symbols(): void
    {
        $user = User::factory()->create();

        foreach (['Com Name', 'Com-Name', '_ComName', 'Com!Name'] as $invalid) {
            $this->actingAs($user)
                ->post(route('communities.store'), ['name' => $invalid])
                ->assertSessionHasErrors('name');
        }

        $this->assertDatabaseCount('communities', 0);
    }

    public function test_community_name_rejects_case_insensitive_duplicates(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('communities.store'), ['name' => 'ComName'])
            ->assertRedirect();

        foreach (['comname', 'COMNAME', 'cOmNaMe'] as $duplicate) {
            $this->actingAs($user)
                ->post(route('communities.store'), ['name' => $duplicate])
                ->assertSessionHasErrors('name');
        }

        $this->assertDatabaseCount('communities', 1);
    }

    public function test_community_urls_and_submit_query_resolve_case_insensitively(): void
    {
        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'ComName',
            'slug' => 'ComName',
            'creator_id' => $user->id,
        ]);
        $community->members()->attach($user->id, ['role' => 'admin']);

        $this->actingAs($user)
            ->get('/t/comname')
            ->assertOk()
            ->assertSee('t/ComName');

        $this->actingAs($user)
            ->get('/t/COMNAME')
            ->assertOk()
            ->assertSee('t/ComName');

        $this->actingAs($user)
            ->get(route('posts.create.global', ['community' => 'comname']))
            ->assertOk()
            ->assertSee('Posting to t/ComName');
    }

    public function test_normalization_migration_converts_legacy_names_and_resolves_collisions(): void
    {
        $user = User::factory()->create();
        $now = now();

        DB::table('communities')->insert([
            [
                'name' => 'Laravel Builders',
                'slug' => 'laravel-builders',
                'creator_id' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'cosmic arts',
                'slug' => 'cosmic-arts',
                'creator_id' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Star Club',
                'slug' => 'star-club',
                'creator_id' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'StarClub',
                'slug' => 'starclub',
                'creator_id' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $migration = require database_path('migrations/2026_12_15_000005_normalize_community_names_and_slugs.php');
        $migration->up();

        $this->assertDatabaseHas('communities', ['name' => 'LaravelBuilders', 'slug' => 'LaravelBuilders']);
        $this->assertDatabaseHas('communities', ['name' => 'CosmicArts', 'slug' => 'CosmicArts']);
        $this->assertDatabaseHas('communities', ['name' => 'StarClub', 'slug' => 'StarClub']);
        $this->assertDatabaseHas('communities', ['name' => 'StarClub2', 'slug' => 'StarClub2']);
    }
}
