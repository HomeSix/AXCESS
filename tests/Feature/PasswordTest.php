<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = Branch::query()->create([
            'name' => 'Main Clinic', 'code' => 'MAIN', 'opens_at' => '08:00', 'closes_at' => '22:00',
        ]);

        $this->staff = User::query()->create([
            'name' => 'Staff One',
            'email' => 'staff@axcess.test',
            'password' => 'password',
            'role' => 'staff',
            'branch_id' => $branch->id,
            'status' => 'active',
        ]);
    }

    public function test_staff_can_change_their_own_password(): void
    {
        $this->actingAs($this->staff)
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('password.edit'));

        $this->assertTrue(password_verify('new-password-123', $this->staff->fresh()->password));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.password.changed',
            'user_id' => $this->staff->id,
        ]);
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $this->actingAs($this->staff)
            ->from('/password')
            ->put('/password', [
                'current_password' => 'not-my-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect('/password')
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(password_verify('password', $this->staff->fresh()->password));
    }

    public function test_new_password_must_be_confirmed(): void
    {
        $this->actingAs($this->staff)
            ->from('/password')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'different-123',
            ])
            ->assertRedirect('/password')
            ->assertSessionHasErrors('password');
    }

    public function test_new_password_must_differ_from_the_current_one(): void
    {
        $this->actingAs($this->staff)
            ->from('/password')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect('/password')
            ->assertSessionHasErrors('password');
    }

    public function test_guests_cannot_change_passwords(): void
    {
        $this->get('/password')->assertRedirect('/login');
        $this->put('/password', [])->assertRedirect('/login');
    }

    public function test_the_password_page_loads_for_any_role(): void
    {
        $this->actingAs($this->staff)
            ->get('/password')
            ->assertOk()
            ->assertSee('Change password');
    }

    public function test_the_audit_log_never_contains_the_password(): void
    {
        $this->actingAs($this->staff)->put('/password', [
            'current_password' => 'password',
            'password' => 'super-secret-value',
            'password_confirmation' => 'super-secret-value',
        ]);

        $log = AuditLog::query()->where('action', 'auth.password.changed')->firstOrFail();

        $this->assertStringNotContainsString('super-secret-value', json_encode($log->new_values));
        $this->assertStringNotContainsString('super-secret-value', json_encode($log->old_values));
    }

    public function test_other_sessions_are_revoked_and_remember_token_rotated(): void
    {
        config(['session.driver' => 'database']);

        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'other-device-session',
            'user_id' => $this->staff->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => time(),
        ]);

        $oldRememberToken = $this->staff->remember_token;

        $this->actingAs($this->staff)
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('password.edit'));

        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session']);

        $this->assertNotSame($oldRememberToken, $this->staff->fresh()->remember_token);
    }
}
