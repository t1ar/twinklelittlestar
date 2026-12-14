<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\PostImage;
use App\Models\User;
use App\Support\FeedViewPreference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserUiPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_style_persists_to_database_and_survives_fresh_session(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Persist View',
            'slug' => 'persist-view',
            'creator_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('posts.store', $community), [
                'title' => 'Persistent Card Post',
                'images' => [UploadedFile::fake()->image('photo.jpg', 1000, 700)],
            ])
            ->assertRedirect();

        $image = PostImage::firstOrFail();

        // Switch to card via query parameter
        $this->actingAs($user)
            ->get(route('home', ['view' => 'card']))
            ->assertOk()
            ->assertCookie(FeedViewPreference::COOKIE_KEY, 'card')
            ->assertSee($image->url, false);

        $this->assertSame('card', $user->fresh()->feed_view);

        // Simulate a brand-new session (e.g. different device / expired session)
        $this->flushSession();

        $this->actingAs($user->fresh())
            ->get(route('home'))
            ->assertOk()
            ->assertSee($image->url, false);
    }

    public function test_guest_post_style_persists_via_cookie_across_sessions(): void
    {
        Storage::fake('public');

        $creator = User::factory()->create();
        $community = Community::create([
            'name' => 'Guest View',
            'slug' => 'guest-view',
            'creator_id' => $creator->id,
        ]);

        $this->actingAs($creator)
            ->post(route('posts.store', $community), [
                'title' => 'Guest Card Post',
                'images' => [UploadedFile::fake()->image('guest.jpg', 1000, 700)],
            ])
            ->assertRedirect();

        $image = PostImage::firstOrFail();
        auth()->logout();
        $this->flushSession();

        // Guest switches to card -> sets cookie
        $this->get(route('home', ['view' => 'card']))
            ->assertOk()
            ->assertCookie(FeedViewPreference::COOKIE_KEY, 'card')
            ->assertSee($image->url, false);

        // Fresh session with cookie still renders card
        $this->flushSession();
        $this->withCookie(FeedViewPreference::COOKIE_KEY, 'card')
            ->get(route('home'))
            ->assertOk()
            ->assertSee($image->url, false);
    }

    public function test_ui_preferences_endpoint_updates_theme_mode_and_feed_view_and_embeds_server_mode(): void
    {
        $user = User::factory()->create();

        // Guests cannot call PATCH /preferences/ui
        $this->patchJson(route('preferences.ui.update'), ['theme_mode' => 'dark'])
            ->assertUnauthorized();

        // Invalid values rejected
        $this->actingAs($user)
            ->patchJson(route('preferences.ui.update'), [
                'theme_mode' => 'neon',
                'feed_view' => 'grid',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['theme_mode', 'feed_view']);

        // Valid update persists to DB
        $this->actingAs($user)
            ->patchJson(route('preferences.ui.update'), [
                'theme_mode' => 'dark',
                'feed_view' => 'card',
            ])
            ->assertOk()
            ->assertJson([
                'theme_mode' => 'dark',
                'feed_view' => 'card',
            ]);

        $fresh = $user->fresh();
        $this->assertSame('dark', $fresh->theme_mode);
        $this->assertSame('card', $fresh->feed_view);

        // Server-saved theme_mode is embedded in theme-init-script on new device/session
        $this->flushSession();
        $this->actingAs($fresh)
            ->get(route('home'))
            ->assertOk()
            ->assertSee("var SERVER_MODE = 'dark';", false);

        // Settings page shows both Display Mode and Post Layout controls
        $this->actingAs($fresh)
            ->get(route('settings'))
            ->assertOk()
            ->assertSee('Display Mode')
            ->assertSee('Post Layout')
            ->assertSee("setFeedView('compact')", false)
            ->assertSee("setFeedView('card')", false);
    }

    public function test_settings_renders_tnc_popup_modal_and_tnc_route_works(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings'))
            ->assertOk()
            ->assertSee('tncOpen = true', false)
            ->assertSee('1. Acceptance of Terms');

        $this->get(route('tnc'))
            ->assertOk()
            ->assertSee('1. Acceptance of Terms');
    }
}
