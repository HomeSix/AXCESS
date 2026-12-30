<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_page_loads(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertHeader('Pragma', 'no-cache')
            ->assertHeader('Expires', '0');

        $this->assertStringContainsString('no-store', $this->get('/login')->headers->get('Cache-Control'));
    }

    public function test_manager_can_log_in(): void
    {
        $manager = User::query()->where('email', 'manager@axcess.test')->firstOrFail();

        $response = $this->post('/login', [
            'email' => $manager->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($manager);
    }

    public function test_invalid_credentials_return_an_email_error(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'manager@axcess.test',
            'password' => 'not-the-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => 'Email or password is incorrect.']);
        $this->assertGuest();
    }

    public function test_remember_me_persists_a_remember_token(): void
    {
        $staff = User::query()->where('email', 'doctor1@axcess.test')->firstOrFail();

        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($staff);
        $this->assertNotNull($staff->fresh()->remember_token);
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $user = User::query()->where('email', 'admin@axcess.test')->firstOrFail();

        $this->actingAs($user)->get('/login')->assertRedirect('/');
    }

    public function test_user_can_log_out(): void
    {
        $user = User::query()->where('email', 'manager@axcess.test')->firstOrFail();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_google_button_is_hidden_when_not_configured(): void
    {
        $this->get('/login')->assertDontSee('Continue with Google');
    }

    public function test_google_redirect_fails_gracefully_when_not_configured(): void
    {
        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }
}
