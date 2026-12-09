<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\LeaveRequest;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LeaveEntitlementTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private Position $doctor;

    private Position $receptionist;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::query()->create([
            'name' => 'Main Clinic', 'code' => 'MAIN', 'opens_at' => '08:00', 'closes_at' => '22:00',
        ]);

        $this->doctor = Position::query()->create([
            'name' => 'Doctor', 'slug' => 'doctor', 'is_clinical' => true, 'leave_days' => 14,
        ]);

        $this->receptionist = Position::query()->create([
            'name' => 'Receptionist', 'slug' => 'receptionist', 'is_clinical' => false, 'leave_days' => 12,
        ]);
    }

    public function test_allowance_inherits_the_position_default(): void
    {
        $doctor = $this->user($this->doctor->id);
        $receptionist = $this->user($this->receptionist->id);

        $this->assertSame(14, $doctor->leaveAllowance());
        $this->assertSame(12, $receptionist->leaveAllowance());
    }

    public function test_a_personal_override_beats_the_position_default(): void
    {
        $doctor = $this->user($this->doctor->id);
        $doctor->update(['leave_entitlement_days' => 21]);

        $this->assertSame(21, $doctor->fresh()->leaveAllowance());
    }

    public function test_only_approved_leave_counts_as_used(): void
    {
        $doctor = $this->user($this->doctor->id);

        $this->leave($doctor, 'approved', 3);
        $this->leave($doctor, 'pending', 5);
        $this->leave($doctor, 'rejected', 2);

        $this->assertSame(3, $doctor->leaveDaysUsed());
    }

    public function test_leave_from_another_year_does_not_count(): void
    {
        $doctor = $this->user($this->doctor->id);

        LeaveRequest::query()->create([
            'user_id' => $doctor->id,
            'leave_type' => 'annual',
            'starts_on' => now()->subYear()->startOfYear()->toDateString(),
            'ends_on' => now()->subYear()->startOfYear()->addDays(2)->toDateString(),
            'reason' => 'Last year',
            'status' => 'approved',
        ]);

        $this->assertSame(0, $doctor->leaveDaysUsed());
    }

    public function test_admin_can_set_a_staff_members_entitlement(): void
    {
        $admin = $this->user(null, 'admin');
        $admin->update(['role' => 'admin']);
        $doctor = $this->user($this->doctor->id);

        $this->actingAs($admin)
            ->put("/staff/{$doctor->id}", [
                'name' => $doctor->name,
                'email' => $doctor->email,
                'role' => 'staff',
                'branch_id' => $this->branch->id,
                'position_id' => $this->doctor->id,
                'employment_type' => 'full_time',
                'status' => 'active',
                'leave_entitlement_days' => 18,
            ])
            ->assertRedirect(route('staff.index'));

        $this->assertSame(18, $doctor->fresh()->leaveAllowance());
    }

    public function test_manager_cannot_change_entitlement(): void
    {
        $manager = $this->user(null, 'manager');
        $manager->update(['role' => 'manager']);
        $doctor = $this->user($this->doctor->id);

        $this->actingAs($manager)
            ->put("/staff/{$doctor->id}", [
                'name' => $doctor->name,
                'email' => $doctor->email,
                'employment_type' => 'full_time',
                'position_id' => $this->doctor->id,
                'leave_entitlement_days' => 30,
            ])
            ->assertRedirect(route('staff.index'));

        $this->assertNull($doctor->fresh()->leave_entitlement_days);
        $this->assertSame(14, $doctor->fresh()->leaveAllowance());
    }

    private function user(?int $positionId, string $local = 'staff'): User
    {
        return User::query()->create([
            'name' => 'Staff '.uniqid(),
            'email' => $local.'.'.uniqid().'@axcess.test',
            'password' => 'password',
            'role' => 'staff',
            'branch_id' => $this->branch->id,
            'position_id' => $positionId,
            'status' => 'active',
        ]);
    }

    private function leave(User $user, string $status, int $days): LeaveRequest
    {
        $start = Carbon::today()->addDays(1);

        return LeaveRequest::query()->create([
            'user_id' => $user->id,
            'leave_type' => 'annual',
            'starts_on' => $start->toDateString(),
            'ends_on' => $start->copy()->addDays($days - 1)->toDateString(),
            'reason' => 'Test',
            'status' => $status,
        ]);
    }
}
