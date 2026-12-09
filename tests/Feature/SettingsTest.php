<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Position;
use App\Models\SchedulingRule;
use App\Models\Shift;
use App\Models\StaffingRequirement;
use App\Models\User;
use App\Services\CoverageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private Position $doctor;

    private Position $nurse;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::query()->create([
            'name' => 'Main Clinic', 'code' => 'MAIN', 'opens_at' => '08:00', 'closes_at' => '22:00',
        ]);

        $this->doctor = Position::query()->create([
            'name' => 'Doctor', 'slug' => 'doctor', 'is_clinical' => true, 'leave_days' => 14,
        ]);

        $this->nurse = Position::query()->create([
            'name' => 'Nurse', 'slug' => 'nurse', 'is_clinical' => true, 'leave_days' => 14,
        ]);

        SchedulingRule::query()->create([
            'branch_id' => null,
            'default_shift_minutes' => 600,
            'break_minutes' => 60,
            'min_shift_minutes' => 240,
            'max_shift_minutes' => 720,
            'max_weekly_minutes' => 3000,
            'min_rest_minutes' => 480,
        ]);

        $this->admin = User::query()->create([
            'name' => 'Admin', 'email' => 'admin@axcess.test', 'password' => 'password',
            'role' => 'admin', 'status' => 'active',
        ]);
    }

    public function test_admin_can_open_settings(): void
    {
        $this->actingAs($this->admin)
            ->get('/settings')
            ->assertOk()
            ->assertSee('Scheduling rules')
            ->assertSee('Coverage requirements');
    }

    public function test_non_admin_gets_403(): void
    {
        $manager = User::query()->create([
            'name' => 'Manager', 'email' => 'manager@axcess.test', 'password' => 'password',
            'role' => 'manager', 'branch_id' => $this->branch->id, 'status' => 'active',
        ]);

        $this->actingAs($manager)->get('/settings')->assertForbidden();
        $this->actingAs($manager)->put('/settings', [])->assertForbidden();
    }

    public function test_updating_the_doctor_minimum_changes_coverage(): void
    {
        $requirement = StaffingRequirement::query()->create([
            'branch_id' => $this->branch->id,
            'department_id' => null,
            'position_id' => $this->doctor->id,
            'normal_min' => 1,
            'break_min' => 1,
        ]);

        $coverage = app(CoverageService::class);

        // One doctor on the roster satisfies a minimum of 1.
        $this->doctorShift('08:00', '22:00');
        $this->assertTrue($coverage->summary($this->branch->id, now())['ok']);

        $this->actingAs($this->admin)
            ->put('/settings/requirements', [
                'requirements' => [
                    $requirement->id => ['normal_min' => 2, 'break_min' => 1],
                ],
            ])
            ->assertRedirect(route('settings.index'));

        // Now two are required, so the same roster fails.
        $this->assertFalse($coverage->summary($this->branch->id, now())['ok']);
    }

    public function test_break_minimum_cannot_exceed_the_normal_minimum(): void
    {
        $requirement = StaffingRequirement::query()->create([
            'branch_id' => $this->branch->id,
            'department_id' => null,
            'position_id' => $this->nurse->id,
            'normal_min' => 1,
            'break_min' => 1,
        ]);

        $this->actingAs($this->admin)
            ->from('/settings')
            ->put('/settings/requirements', [
                'requirements' => [
                    $requirement->id => ['normal_min' => 1, 'break_min' => 4],
                ],
            ])
            ->assertRedirect('/settings')
            ->assertSessionHasErrors('requirements.'.$requirement->id.'.break_min');
    }

    public function test_updating_min_shift_minutes_changes_validation(): void
    {
        $staff = User::query()->create([
            'name' => 'Doctor One', 'email' => 'doc@axcess.test', 'password' => 'password',
            'role' => 'staff', 'branch_id' => $this->branch->id, 'position_id' => $this->doctor->id,
            'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->put('/settings', [
                'default_shift_minutes' => 600,
                'break_minutes' => 60,
                'min_shift_minutes' => 600,
                'max_shift_minutes' => 720,
                'max_weekly_minutes' => 3000,
                'min_rest_minutes' => 480,
            ])
            ->assertRedirect(route('settings.index'));

        $errors = app(CoverageService::class)->validateShift([
            'user_id' => $staff->id,
            'branch_id' => $this->branch->id,
            'starts_at' => '2026-02-02 08:00:00',
            'ends_at' => '2026-02-02 16:00:00',
        ]);

        $this->assertStringContainsString('shorter than the 600-minute minimum', implode(' ', $errors));
    }

    public function test_settings_changes_are_audited(): void
    {
        $requirement = StaffingRequirement::query()->create([
            'branch_id' => $this->branch->id,
            'department_id' => null,
            'position_id' => $this->doctor->id,
            'normal_min' => 1,
            'break_min' => 1,
        ]);

        $this->actingAs($this->admin)->put('/settings', [
            'default_shift_minutes' => 600,
            'break_minutes' => 45,
            'min_shift_minutes' => 300,
            'max_shift_minutes' => 700,
            'max_weekly_minutes' => 2800,
            'min_rest_minutes' => 540,
        ])->assertRedirect(route('settings.index'));

        $this->actingAs($this->admin)->put('/settings/requirements', [
            'requirements' => [$requirement->id => ['normal_min' => 3, 'break_min' => 2]],
        ])->assertRedirect(route('settings.index'));

        $this->actingAs($this->admin)->put('/settings/positions', [
            'positions' => [$this->doctor->id => ['leave_days' => 21]],
        ])->assertRedirect(route('settings.index'));

        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.updated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.requirement.updated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.position.updated']);

        $this->assertSame(21, $this->doctor->fresh()->leave_days);
    }

    public function test_weekly_maximum_is_enforced(): void
    {
        $staff = User::query()->create([
            'name' => 'Doctor Two', 'email' => 'doc2@axcess.test', 'password' => 'password',
            'role' => 'staff', 'branch_id' => $this->branch->id, 'position_id' => $this->doctor->id,
            'status' => 'active',
        ]);

        SchedulingRule::query()->whereNull('branch_id')->update(['max_weekly_minutes' => 600]);

        Shift::query()->create([
            'user_id' => $staff->id,
            'branch_id' => $this->branch->id,
            'starts_at' => '2026-02-02 08:00:00',
            'ends_at' => '2026-02-02 18:00:00',
        ]);

        $errors = app(CoverageService::class)->validateShift([
            'user_id' => $staff->id,
            'branch_id' => $this->branch->id,
            'starts_at' => '2026-02-03 08:00:00',
            'ends_at' => '2026-02-03 16:00:00',
        ]);

        $this->assertStringContainsString('weekly maximum', implode(' ', $errors));
    }

    public function test_minimum_rest_is_enforced(): void
    {
        $staff = User::query()->create([
            'name' => 'Doctor Three', 'email' => 'doc3@axcess.test', 'password' => 'password',
            'role' => 'staff', 'branch_id' => $this->branch->id, 'position_id' => $this->doctor->id,
            'status' => 'active',
        ]);

        Shift::query()->create([
            'user_id' => $staff->id,
            'branch_id' => $this->branch->id,
            'starts_at' => '2026-02-02 08:00:00',
            'ends_at' => '2026-02-02 18:00:00',
        ]);

        // Only 4 hours later — below the 8-hour rest requirement.
        $errors = app(CoverageService::class)->validateShift([
            'user_id' => $staff->id,
            'branch_id' => $this->branch->id,
            'starts_at' => '2026-02-02 22:00:00',
            'ends_at' => '2026-02-03 06:00:00',
        ]);

        $this->assertStringContainsString('rest', implode(' ', $errors));
    }

    private function doctorShift(string $start, string $end): Shift
    {
        $user = User::query()->create([
            'name' => 'Doctor '.uniqid(),
            'email' => 'd'.uniqid().'@axcess.test',
            'password' => 'password',
            'role' => 'staff',
            'branch_id' => $this->branch->id,
            'position_id' => $this->doctor->id,
            'status' => 'active',
        ]);

        return Shift::query()->create([
            'user_id' => $user->id,
            'branch_id' => $this->branch->id,
            'starts_at' => now()->toDateString().' '.$start,
            'ends_at' => now()->toDateString().' '.$end,
        ]);
    }
}
