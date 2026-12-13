<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemePreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_topbar_theme_toggle_is_removed_and_profile_popup_has_display_mode_modal(): void
    {
        $user = User::factory()->create();

        // Guest: no topbarThemeToggle, no themeModal, includes system preference init script
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="topbarThemeToggle"', false)
            ->assertDontSee('id="themeModal"', false)
            ->assertSee('twinkle_theme_mode', false)
            ->assertSee("localStorage.removeItem('theme')", false)
            ->assertSee('prefers-color-scheme: light', false);

        // Authenticated user: no topbarThemeToggle, profile dropdown trigger + #themeModal with 3 options
        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="topbarThemeToggle"', false)
            ->assertSee('id="dropdownThemeToggle"', false)
            ->assertSee('id="themeModal"', false)
            ->assertSee('data-theme-option="system"', false)
            ->assertSee('data-theme-option="dark"', false)
            ->assertSee('data-theme-option="light"', false)
            ->assertSee('Follow Device')
            ->assertSee('Dark Mode')
            ->assertSee('Light Mode');
    }

    public function test_settings_page_shows_all_three_display_mode_options(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings'))
            ->assertOk()
            ->assertSee('Follow Device')
            ->assertSee('Dark Mode')
            ->assertSee('Light Mode')
            ->assertSee("setMode('system')", false)
            ->assertSee("setMode('dark')", false)
            ->assertSee("setMode('light')", false);
    }

    public function test_auth_pages_follow_device_or_user_theme_without_forcing_dark_lock(): void
    {
        foreach ([route('login'), route('register'), route('password.request')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('class="auth-night"', false)
                ->assertDontSee("localStorage.setItem('theme', 'dark')", false)
                ->assertSee('prefers-color-scheme: light', false);
        }
    }
}
