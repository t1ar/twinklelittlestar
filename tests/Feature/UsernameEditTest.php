<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\User;
use App\Services\ContentModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UsernameEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_edit_username_and_receives_security_notification(): void
    {
        $user = User::factory()->create([
            'name' => 'Nova User',
            'username' => 'old_star',
            'email' => 'nova@example.com',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nova User',
                'username' => 'u/New_Star',
                'email' => 'nova@example.com',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertSame('New_Star', $user->username);
        $this->assertNotNull($user->username_changed_at);

        // Old handle returns 404; new handle works case-insensitively
        $this->get('/u/old_star')->assertNotFound();
        $this->get('/u/new_star')
            ->assertOk()
            ->assertSee('u/New_Star');

        // Security notification sent
        $notification = $user->notifications()->latest()->first();
        $this->assertNotNull($notification);
        $this->assertSame('username_changed', $notification->data['event']);
        $this->assertSame('security', $notification->data['category']);

        // Old handle is freed for another user
        $other = User::factory()->create(['username' => 'someone_else']);
        $this->actingAs($other)
            ->patch(route('profile.update'), [
                'name' => $other->name,
                'username' => 'old_star',
                'email' => $other->email,
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame('old_star', $other->fresh()->username);

        // User can log in with the new username case-insensitively
        auth()->logout();
        $this->post(route('login'), [
            'login_id' => 'new_star',
            'password' => 'password',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_username_change_enforces_30_day_cooldown_without_blocking_other_profile_edits(): void
    {
        $user = User::factory()->create([
            'name' => 'Stargazer',
            'username' => 'first_tag',
            'email' => 'star@example.com',
        ]);

        // First change succeeds
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Stargazer',
                'username' => 'second_tag',
                'email' => 'star@example.com',
            ])
            ->assertSessionHasNoErrors();

        // Immediate second username change is blocked by cooldown
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Stargazer',
                'username' => 'third_tag',
                'email' => 'star@example.com',
            ])
            ->assertSessionHasErrors('username');

        $this->assertSame('second_tag', $user->fresh()->username);

        // Updating display name & bio during cooldown still succeeds
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Stargazer Updated',
                'email' => 'star@example.com',
                'bio' => 'Watching constellations',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Stargazer Updated', $user->fresh()->name);

        // After 30 days, changing username succeeds again
        $user->forceFill(['username_changed_at' => now()->subDays(31)])->save();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Stargazer Updated',
                'username' => 'third_tag',
                'email' => 'star@example.com',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('third_tag', $user->fresh()->username);
    }

    public function test_username_validation_rejects_invalid_format_and_case_insensitive_duplicates(): void
    {
        $taken = User::factory()->create(['username' => 'CosmicFox']);
        $user = User::factory()->create(['username' => 'my_handle']);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'username' => 'bad handle!',
                'email' => $user->email,
            ])
            ->assertSessionHasErrors('username');

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'username' => 'ab',
                'email' => $user->email,
            ])
            ->assertSessionHasErrors('username');

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'username' => 'cosmicfox',
                'email' => $user->email,
            ])
            ->assertSessionHasErrors('username');

        $this->assertSame('my_handle', $user->fresh()->username);
        $this->assertSame('CosmicFox', $taken->fresh()->username);
    }

    public function test_content_moderation_blocks_disallowed_username(): void
    {
        $user = User::factory()->create(['username' => 'clean_name']);

        $this->mock(ContentModerationService::class, function ($mock): void {
            $mock->shouldReceive('assertAllowed')
                ->once()
                ->andThrow(ValidationException::withMessages(['username' => 'User tag blocked by safety moderation.']));
        });

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'username' => 'bad_word_tag',
                'email' => $user->email,
            ])
            ->assertSessionHasErrors('username');

        $this->assertSame('clean_name', $user->fresh()->username);
    }

    public function test_ui_renders_u_prefix_consistently(): void
    {
        $user = User::factory()->create([
            'name' => 'Orion',
            'username' => 'orion_belt',
        ]);
        $community = Community::create([
            'name' => 'Astronomy',
            'slug' => 'Astronomy',
            'creator_id' => $user->id,
            'visibility' => 'public',
        ]);
        $community->members()->attach($user->id, ['role' => 'admin']);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('u/orion_belt');

        $this->get(route('users.show', $user))
            ->assertOk()
            ->assertSee('u/orion_belt');

        $this->get(route('search.index', ['q' => 'u/orion']))
            ->assertOk()
            ->assertSee('u/orion_belt');
    }
}
