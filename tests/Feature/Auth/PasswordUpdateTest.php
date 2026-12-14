<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('updatePassword', 'current_password')
            ->assertRedirect('/profile');
    }

    public function test_google_user_without_password_can_set_password_without_current_password(): void
    {
        $user = User::factory()->create(['password' => null]);
        $user->forceFill(['google_id' => 'google-123'])->save();

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Set Password')
            ->assertDontSee('update_password_current_password');

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile')
            ->assertSessionHas('status', 'password-set');

        $user->refresh();
        $this->assertTrue(Hash::check('new-password', $user->password));
        $this->assertSame('google-123', $user->google_id);
        $this->assertSame(1, $user->notifications()->count());

        $this->post('/logout');

        $this->post('/login', [
            'login_id' => $user->email,
            'password' => 'new-password',
        ])->assertRedirect(route('home', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_google_user_must_provide_current_password_after_setting_one(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['google_id' => 'google-456'])->save();

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Update Password')
            ->assertSee('update_password_current_password');

        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'password' => 'another-password',
                'password_confirmation' => 'another-password',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password')
            ->assertRedirect('/profile');

        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'another-password',
                'password_confirmation' => 'another-password',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile')
            ->assertSessionHas('status', 'password-updated');

        $this->assertTrue(Hash::check('another-password', $user->refresh()->password));
    }

    public function test_google_user_without_password_must_confirm_new_password(): void
    {
        $user = User::factory()->create(['password' => null]);
        $user->forceFill(['google_id' => 'google-789'])->save();

        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'password' => 'new-password',
                'password_confirmation' => 'different-password',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'password')
            ->assertRedirect('/profile');

        $this->assertNull($user->refresh()->password);
    }
}
