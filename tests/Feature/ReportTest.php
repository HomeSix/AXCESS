<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\LeaveRequest;
use App\Models\Position;
use App\Models\SchedulingRule;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private Branch $main;

    private Branch $north;

    private User $manager;

    private User $staff;

    private User $northStaff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->main = Branch::query()->create([
            'name' => 'Main Clinic', 'code' => 'MAIN', 'opens_at' => '08:00', 'closes_at' => '22:00',
        ]);

        $this->north = Branch::query()->create([
            'name' => 'North Clinic', 'code' => 'NORTH', 'opens_at' => '09:00', 'closes_at' => '19:00',
        ]);

        SchedulingRule::query()->create([
            'branch_id' => null, 'min_shift_minutes' => 240, 'max_shift_minutes' => 720,
        ]);

        $position = Position::query()->create([
            'name' => 'Doctor', 'slug' => 'doctor', 'is_clinical' => true, 'leave_days' => 14,
        ]);

        $this->manager = $this->user($this->main, 'manager', 'Manager');
        $this->staff = $this->user($this->main, 'staff', 'Main Staff', $position->id);
        $this->northStaff = $this->user($this->north, 'staff', 'North Staff', $position->id);
    }

    public function test_worked_minutes_exclude_breaks(): void
    {
        $shift = Shift::query()->create([
            'user_id' => $this->staff->id,
            'branch_id' => $this->main->id,
            'starts_at' => '2026-01-05 08:00:00',
            'ends_at' => '2026-01-05 18:00:00',
        ]);

        $shift->breaks()->create([
            'starts_at' => '2026-01-05 12:00:00',
            'ends_at' => '2026-01-05 13:00:00',
        ]);

        $rows = $this->actingAs($this->manager)
            ->get('/reports?from=2026-01-01&to=2026-01-31')
            ->viewData('rows');

        $row = $rows->firstWhere('user.id', $this->staff->id);

        $this->assertSame(600, $row['scheduled_minutes']);
        $this->assertSame(540, $row['worked_minutes']);
    }

    public function test_overtime_is_reported_separately(): void
    {
        Shift::query()->create([
            'user_id' => $this->staff->id,
            'branch_id' => $this->main->id,
            'starts_at' => '2026-01-05 06:00:00',
            'ends_at' => '2026-01-05 16:00:00',
        ]);

        $rows = $this->actingAs($this->manager)
            ->get('/reports?from=2026-01-01&to=2026-01-31')
            ->viewData('rows');

        $row = $rows->firstWhere('user.id', $this->staff->id);

        $this->assertSame(120, $row['overtime_minutes']);
    }

    public function test_leave_days_are_inclusive_and_clipped_to_the_range(): void
    {
        // Leave runs 30 Jan – 4 Feb; the report only covers January.
        LeaveRequest::query()->create([
            'user_id' => $this->staff->id,
            'leave_type' => 'annual',
            'starts_on' => '2026-01-30',
            'ends_on' => '2026-02-04',
            'reason' => 'Trip',
            'status' => 'approved',
        ]);

        $rows = $this->actingAs($this->manager)
            ->get('/reports?from=2026-01-01&to=2026-01-31')
            ->viewData('rows');

        $row = $rows->firstWhere('user.id', $this->staff->id);

        // 30 and 31 January only.
        $this->assertSame(2, $row['leave_days']);
    }

    public function test_staff_only_sees_their_own_row(): void
    {
        $this->shift($this->staff, $this->main, '2026-01-05');
        $this->shift($this->northStaff, $this->north, '2026-01-05');

        $rows = $this->actingAs($this->staff)
            ->get('/reports?from=2026-01-01&to=2026-01-31')
            ->viewData('rows');

        $this->assertCount(1, $rows);
        $this->assertSame($this->staff->id, $rows[0]['user']->id);
    }

    public function test_manager_only_sees_their_branch(): void
    {
        $this->shift($this->staff, $this->main, '2026-01-05');
        $this->shift($this->northStaff, $this->north, '2026-01-05');

        $rows = $this->actingAs($this->manager)
            ->get('/reports?from=2026-01-01&to=2026-01-31')
            ->viewData('rows');

        $this->assertTrue($rows->contains('user.id', $this->staff->id));
        $this->assertFalse($rows->contains('user.id', $this->northStaff->id));
    }

    public function test_date_range_filters_shifts(): void
    {
        $this->shift($this->staff, $this->main, '2026-01-05');
        $this->shift($this->staff, $this->main, '2026-03-05');

        $rows = $this->actingAs($this->manager)
            ->get('/reports?from=2026-01-01&to=2026-01-31')
            ->viewData('rows');

        $row = $rows->firstWhere('user.id', $this->staff->id);

        $this->assertSame(1, $row['shifts']);
    }

    public function test_default_range_is_this_month(): void
    {
        $response = $this->actingAs($this->manager)->get('/reports');

        $this->assertSame(now()->startOfMonth()->toDateString(), $response->viewData('from')->toDateString());
        $this->assertSame(now()->startOfDay()->toDateString(), $response->viewData('to')->toDateString());
    }

    public function test_leave_by_type_totals(): void
    {
        LeaveRequest::query()->create([
            'user_id' => $this->staff->id,
            'leave_type' => 'sick',
            'starts_on' => '2026-01-10',
            'ends_on' => '2026-01-11',
            'reason' => 'Flu',
            'status' => 'approved',
        ]);

        $byType = $this->actingAs($this->manager)
            ->get('/reports?from=2026-01-01&to=2026-01-31')
            ->viewData('leaveByType');

        $this->assertSame('sick', $byType[0]['type']);
        $this->assertSame(2, $byType[0]['days']);
    }

    private function shift(User $user, Branch $branch, string $date): Shift
    {
        return Shift::query()->create([
            'user_id' => $user->id,
            'branch_id' => $branch->id,
            'starts_at' => $date.' 08:00:00',
            'ends_at' => $date.' 16:00:00',
        ]);
    }

    private function user(Branch $branch, string $role, string $name, ?int $positionId = null): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'.'.uniqid().'@axcess.test',
            'password' => 'password',
            'role' => $role,
            'branch_id' => $branch->id,
            'position_id' => $positionId,
            'status' => 'active',
        ]);
    }
}
