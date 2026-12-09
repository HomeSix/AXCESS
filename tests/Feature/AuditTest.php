<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class AuditTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::query()->create([
            'name' => 'Main Clinic', 'code' => 'MAIN', 'opens_at' => '08:00', 'closes_at' => '22:00',
        ]);
    }

    public function test_successful_login_is_audited(): void
    {
        $user = $this->user('staff', 'staff@axcess.test');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.login',
            'user_id' => $user->id,
        ]);
    }

    public function test_failed_login_is_audited_without_a_user(): void
    {
        $this->from('/login')->post('/login', [
            'email' => 'nobody@axcess.test',
            'password' => 'wrong',
        ])->assertRedirect('/login');

        $log = AuditLog::query()->where('action', 'auth.login.failed')->firstOrFail();

        $this->assertNull($log->user_id);
        $this->assertStringContainsString('nobody@axcess.test', $log->reason);
    }

    public function test_logout_is_audited(): void
    {
        $user = $this->user('staff', 'staff@axcess.test');

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.logout',
            'user_id' => $user->id,
        ]);
    }

    public function test_google_sign_in_is_audited_and_links_the_account(): void
    {
        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
        ]);

        $user = $this->user('staff', 'google@axcess.test');

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-123');
        $socialiteUser->shouldReceive('getEmail')->andReturn($user->email);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-123', $user->fresh()->google_id);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.google.login',
            'user_id' => $user->id,
        ]);
    }

    public function test_google_sign_in_with_unknown_email_is_rejected(): void
    {
        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
        ]);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-999');
        $socialiteUser->shouldReceive('getEmail')->andReturn('unknown@axcess.test');

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_view_the_audit_log(): void
    {
        $admin = $this->user('admin', 'admin@axcess.test');

        AuditLog::record('branch.created', $this->branch, [], ['code' => 'MAIN']);

        $this->actingAs($admin)
            ->get('/audit')
            ->assertOk()
            ->assertSee('branch.created')
            ->assertSee('Audit log');
    }

    public function test_non_admin_cannot_view_the_audit_log(): void
    {
        $manager = $this->user('manager', 'manager@axcess.test');

        $this->actingAs($manager)->get('/audit')->assertForbidden();
    }

    public function test_audit_log_can_be_filtered_by_action(): void
    {
        $admin = $this->user('admin', 'admin@axcess.test');

        AuditLog::record('branch.created');
        AuditLog::record('shift.created');

        $logs = $this->actingAs($admin)
            ->get('/audit?action=shift.created')
            ->viewData('logs');

        $this->assertSame('shift.created', $logs->first()->action);
    }

    public function test_passwords_never_appear_in_audit_values(): void
    {
        $admin = $this->user('admin', 'admin@axcess.test');
        $position = Position::query()->create(['name' => 'Nurse', 'slug' => 'nurse', 'is_clinical' => true]);

        $this->actingAs($admin)->post('/staff', [
            'name' => 'New Nurse',
            'email' => 'nurse@axcess.test',
            'password' => 'super-secret-password',
            'role' => 'staff',
            'branch_id' => $this->branch->id,
            'position_id' => $position->id,
            'employment_type' => 'full_time',
            'status' => 'active',
        ])->assertRedirect();

        $log = AuditLog::query()->where('action', 'staff.created')->firstOrFail();

        $this->assertArrayNotHasKey('password', $log->new_values ?? []);
        $this->assertStringNotContainsString('super-secret-password', json_encode($log->new_values));
    }

    private function user(string $role, string $email): User
    {
        return User::query()->create([
            'name' => ucfirst($role).' '.uniqid(),
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'branch_id' => $role === 'admin' ? null : $this->branch->id,
            'status' => 'active',
        ]);
    }
}
