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

class HomeAndFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_community_saves_it_and_makes_creator_mod(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('communities.store'), [
                'name' => 'Laravel Builders',
                'description' => 'All about Laravel',
            ]);

        $community = Community::where('slug', 'laravel-builders')->firstOrFail();
        $response->assertRedirect(route('communities.show', $community));

        $this->assertDatabaseHas('communities', [
            'id' => $community->id,
            'name' => 'Laravel Builders',
            'slug' => 'laravel-builders',
            'creator_id' => $user->id,
        ]);

        $this->assertDatabaseHas('community_user', [
            'community_id' => $community->id,
            'user_id' => $user->id,
            'role' => 'admin',
        ]);
    }

    public function test_creating_post_saves_it(): void
    {
        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'General',
            'slug' => 'general',
            'creator_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Hello world',
                'body' => 'First post body',
            ]);

        $post = Post::firstOrFail();
        $response->assertRedirect(route('posts.show', $post));

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'user_id' => $user->id,
            'community_id' => $community->id,
            'title' => 'Hello world',
        ]);
    }

    public function test_creating_post_with_image_saves_rows_and_files_and_homepage_uses_thumbnail_only(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Gallery',
            'slug' => 'gallery',
            'creator_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Sunset',
                'images' => [UploadedFile::fake()->image('sunset.jpg', 1800, 900)],
            ])
            ->assertRedirect();

        $image = PostImage::firstOrFail();
        Storage::disk('public')->assertExists($image->path);
        Storage::disk('public')->assertExists($image->thumb_path);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Sunset')
            ->assertSee($image->thumb_url, false)
            ->assertDontSee($image->url, false);
    }

    public function test_guest_cannot_create_community_or_post(): void
    {
        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Privateish',
            'slug' => 'privateish',
            'creator_id' => $user->id,
        ]);

        $this->post(route('communities.store'), [
            'name' => 'Nope',
        ])->assertRedirect(route('login'));

        $this->post(route('posts.store', $community), [
            'title' => 'Nope',
            'body' => 'Guest body',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('communities', 1);
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_after_login_user_lands_on_homepage(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'login_id' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('home', absolute: false));
    }

    public function test_homepage_shows_communities_link_for_guest_and_auth_user_and_dashboard_redirects(): void
    {
        $communitiesUrl = route('communities.index');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($communitiesUrl, false)
            ->assertSee('Communities');

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee($communitiesUrl, false)
            ->assertSee('Communities');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('home'));
    }
}
