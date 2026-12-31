<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\Position;
use App\Models\SchedulingRule;
use App\Models\Shift;
use App\Models\StaffingRequirement;
use App\Models\StandbyDuty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private User $manager;

    private User $staff;

    private User $otherStaff;

    private Position $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::query()->create([
            'name' => 'Main Clinic', 'code' => 'MAIN', 'opens_at' => '08:00', 'closes_at' => '22:00',
        ]);

        $department = Department::query()->create([
            'branch_id' => $this->branch->id, 'name' => 'General Medicine', 'code' => 'GEN',
        ]);

        $this->doctor = Position::query()->create(['name' => 'Doctor', 'slug' => 'doctor', 'is_clinical' => true, 'leave_days' => 14]);

        SchedulingRule::query()->create([
            'branch_id' => null, 'min_shift_minutes' => 240, 'max_shift_minutes' => 720,
        ]);

        StaffingRequirement::query()->create([
            'branch_id' => $this->branch->id, 'department_id' => null,
            'position_id' => $this->doctor->id, 'normal_min' => 1, 'break_min' => 1,
        ]);

        $this->manager = $this->user('manager', 'manager@axcess.test', 'Manager One');
        $this->staff = $this->user('staff', 'staff@axcess.test', 'Staff One');
        $this->otherStaff = $this->user('staff', 'other@axcess.test', 'Other Person');
    }

    public function test_manager_sees_coverage_status_and_team_shifts(): void
    {
        $this->shiftToday($this->staff);

        $this->actingAs($this->manager)
            ->get('/')
            ->assertOk()
            ->assertSee('Coverage status')
            ->assertSee('Coverage OK')
            ->assertSee('Staff One');
    }

    public function test_staff_dashboard_hides_coverage_and_shows_only_own_shifts(): void
    {
        $this->shiftToday($this->staff);
        $this->shiftToday($this->otherStaff);

        $this->actingAs($this->staff)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Coverage status')
            ->assertSee('Staff One')
            ->assertDontSee('Other Person');
    }

    public function test_stats_match_the_branch_data(): void
    {
        $this->shiftToday($this->staff);

        LeaveRequest::query()->create([
            'user_id' => $this->staff->id,
            'leave_type' => 'annual',
            'starts_on' => now()->addDays(5)->toDateString(),
            'ends_on' => now()->addDays(6)->toDateString(),
            'reason' => 'Test',
            'status' => 'pending',
        ]);

        StandbyDuty::query()->create([
            'user_id' => $this->staff->id,
            'branch_id' => $this->branch->id,
            'duty_date' => now()->toDateString(),
            'status' => 'scheduled',
        ]);

        $response = $this->actingAs($this->manager)->get('/');

        $stats = $response->viewData('stats');

        $this->assertSame(3, $stats['active_staff']);
        $this->assertSame(1, $stats['shifts_today']);
        $this->assertSame(1, $stats['pending_leave']);
        $this->assertSame(1, $stats['standby_today']);
    }

    public function test_coverage_date_can_be_changed(): void
    {
        $date = now()->addDay()->toDateString();

        $this->actingAs($this->manager)
            ->get('/?coverage_date='.$date)
            ->assertOk()
            ->assertSee('Coverage status');

        $this->assertSame($date, $this->actingAs($this->manager)
            ->get('/?coverage_date='.$date)
            ->viewData('coverageDate')
            ->toDateString());
    }

    public function test_staff_sees_upcoming_shift_and_leave_balance(): void
    {
        Shift::query()->create([
            'user_id' => $this->staff->id,
            'branch_id' => $this->branch->id,
            'starts_at' => now()->addDays(2)->setTime(8, 0),
            'ends_at' => now()->addDays(2)->setTime(16, 0),
        ]);

        LeaveRequest::query()->create([
            'user_id' => $this->staff->id,
            'leave_type' => 'annual',
            'starts_on' => now()->addDays(10)->toDateString(),
            'ends_on' => now()->addDays(11)->toDateString(),
            'reason' => 'Approved trip',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->staff)->get('/');

        $response->assertOk()->assertSee('Leave this year');

        $balance = $response->viewData('leaveBalance');

        $this->assertSame(14, $balance['allowance']);
        $this->assertSame(2, $balance['used']);
        $this->assertNotNull($response->viewData('upcomingShift'));
    }

    public function test_manager_can_view_another_branch_by_parameter(): void
    {
        $other = Branch::query()->create([
            'name' => 'North Clinic', 'code' => 'NORTH', 'opens_at' => '09:00', 'closes_at' => '19:00',
        ]);

        $this->actingAs($this->manager)
            ->get('/?branch='.$other->id)
            ->assertOk();

        // Managers are pinned to their own branch regardless of the parameter.
        $this->assertSame($this->branch->id, $this->actingAs($this->manager)
            ->get('/?branch='.$other->id)
            ->viewData('branch')
            ->id);
    }

    private function shiftToday(User $user): Shift
    {
        return Shift::query()->create([
            'user_id' => $user->id,
            'branch_id' => $this->branch->id,
            'starts_at' => now()->setTime(8, 0),
            'ends_at' => now()->setTime(22, 0),
        ]);
    }

    private function user(string $role, string $email, string $name): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'branch_id' => $this->branch->id,
            'position_id' => $this->doctor->id,
            'status' => 'active',
        ]);
    }

    public function test_admin_can_switch_branch_on_the_today_page(): void
    {
        $north = Branch::query()->create([
            'name' => 'North Clinic', 'code' => 'NORTH', 'opens_at' => '09:00', 'closes_at' => '19:00',
        ]);

        $admin = User::query()->create([
            'name' => 'Admin', 'email' => 'admin@axcess.test', 'password' => 'password',
            'role' => 'admin', 'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->get('/?branch='.$north->id);

        $response->assertOk()->assertSee('North Clinic');
        $this->assertSame($north->id, $response->viewData('branch')->id);

        $this->actingAs($admin)
            ->post('/today/branch', ['branch' => $north->id])
            ->assertRedirect(route('dashboard'));

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('North Clinic');
    }

    public function test_manager_cannot_change_the_admin_dashboard_branch(): void
    {
        $this->actingAs($this->manager)
            ->post('/today/branch', ['branch' => $this->branch->id])
            ->assertForbidden();
    }
}
