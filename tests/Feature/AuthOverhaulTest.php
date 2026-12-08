<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DevMailbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class AuthOverhaulTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        DevMailbox::clear();
        parent::tearDown();
    }

    public function test_forgot_password_uses_anti_enumeration_and_populates_dev_mailbox_in_local_mode(): void
    {
        DevMailbox::clear();
        $user = User::factory()->create(['email' => 'alice@example.com']);

        // Non-existent email returns same generic message and records no email
        $this->post(route('password.email'), ['email' => 'missing@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account exists for that email, we have sent a password reset link.')
            ->assertSessionMissing('dev_reset_url');

        $this->assertCount(0, DevMailbox::all());

        // Real email sends reset link, flashes dev_reset_url, and records in DevMailbox
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account exists for that email, we have sent a password reset link.')
            ->assertSessionHas('dev_reset_url');

        $messages = DevMailbox::all();
        $this->assertCount(1, $messages);
        $this->assertSame('alice@example.com', $messages[0]['to']);
        $this->assertNotEmpty($messages[0]['reset_url']);

        // Dev mailbox page renders the captured message
        $this->get(route('dev.mailbox.index'))
            ->assertOk()
            ->assertSee('Reset Your Twinkle Password')
            ->assertSee($messages[0]['reset_url'], false);
    }

    public function test_dev_mailbox_and_google_dev_simulator_return_404_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->get(route('dev.mailbox.index'))->assertNotFound();
        $this->withSession(['_token' => 'test'])
            ->delete(route('dev.mailbox.clear'), ['_token' => 'test'])
            ->assertNotFound();
        $this->get(route('auth.google.dev'))->assertNotFound();
        $this->withSession(['_token' => 'test'])
            ->post(route('auth.google.dev.submit'), [
                '_token' => 'test',
                'name' => 'Prod Hacker',
                'email' => 'hacker@example.com',
            ])->assertNotFound();
    }

    public function test_google_oauth_creates_new_user_with_unique_username_and_logs_in(): void
    {
        config()->set('services.google.client_id', 'fake-client-id');
        config()->set('services.google.client_secret', 'fake-client-secret');

        // Pre-create user with colliding username prefix
        User::factory()->create(['username' => 'johndoe']);

        $socialiteUser = (new SocialiteUser)->map([
            'id' => 'google-123456',
            'name' => 'John Doe',
            'email' => 'johndoe@gmail.com',
        ])->setRaw(['email_verified' => true]);

        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('home', absolute: false));

        $created = User::where('email', 'johndoe@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($created);
        $this->assertSame('google-123456', $created->google_id);
        $this->assertNotSame('johndoe', $created->username);
        $this->assertNotNull($created->email_verified_at);
        $this->assertNull($created->password);
    }

    public function test_google_oauth_auto_links_existing_verified_email_account(): void
    {
        config()->set('services.google.client_id', 'fake-client-id');
        config()->set('services.google.client_secret', 'fake-client-secret');

        $existing = User::factory()->create([
            'email' => 'existing@gmail.com',
            'google_id' => null,
        ]);

        $socialiteUser = (new SocialiteUser)->map([
            'id' => 'google-999',
            'name' => 'Existing User',
            'email' => 'existing@gmail.com',
        ])->setRaw(['email_verified' => true]);

        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('home', absolute: false));

        $this->assertAuthenticatedAs($existing);
        $this->assertSame('google-999', $existing->fresh()->google_id);
    }

    public function test_google_only_user_cannot_login_with_password_and_can_set_password_via_forgot_password(): void
    {
        DevMailbox::clear();
        config()->set('services.google.client_id', null);

        // Create Google-only user via dev simulator
        $this->post(route('auth.google.dev.submit'), [
            'name' => 'Google Only',
            'email' => 'googleonly@example.com',
            'email_verified' => 1,
        ])->assertRedirect(route('home', absolute: false));

        $user = User::where('email', 'googleonly@example.com')->firstOrFail();
        $this->post('/logout');

        // Trying password login shows friendly Google message
        $this->post('/login', [
            'login_id' => 'googleonly@example.com',
            'password' => 'anything',
        ])->assertSessionHasErrors('login_id');

        // Request Forgot Password -> get reset link from DevMailbox -> set password
        $this->post(route('password.email'), ['email' => 'googleonly@example.com'])
            ->assertRedirect();

        $messages = DevMailbox::all();
        $resetUrl = $messages[0]['reset_url'];
        $parsedPath = parse_url($resetUrl, PHP_URL_PATH);
        $token = basename((string) $parsedPath);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => 'googleonly@example.com',
            'password' => 'new-local-pass-123',
            'password_confirmation' => 'new-local-pass-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-local-pass-123', $user->fresh()->password));
    }

    public function test_dev_google_simulator_works_when_credentials_are_empty_in_local_mode(): void
    {
        config()->set('services.google.client_id', null);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('auth.google.dev'));

        $this->get(route('auth.google.dev'))
            ->assertOk()
            ->assertSee('Google Sign-In Simulator');
    }
}
