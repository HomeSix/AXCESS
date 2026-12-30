<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LeaveTest extends TestCase
{
    use RefreshDatabase;

    private Branch $main;

    private Branch $north;

    private User $manager;

    private User $staff;

    private User $northManager;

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

        $this->manager = $this->user('manager', $this->main->id, 'manager@axcess.test');
        $this->staff = $this->user('staff', $this->main->id, 'staff@axcess.test');
        $this->northManager = $this->user('manager', $this->north->id, 'north.manager@axcess.test');
        $this->northStaff = $this->user('staff', $this->north->id, 'north.staff@axcess.test');
    }

    public function test_staff_submits_a_leave_request_and_it_is_pending(): void
    {
        $this->actingAs($this->staff)
            ->post('/leave', [
                'leave_type' => 'annual',
                'starts_on' => $this->inDays(5),
                'ends_on' => $this->inDays(7),
                'reason' => 'Family trip.',
            ])
            ->assertRedirect(route('leave.index'));

        $leave = LeaveRequest::query()->firstOrFail();

        $this->assertSame('pending', $leave->status);
        $this->assertSame($this->staff->id, $leave->user_id);
        $this->assertSame(3, $leave->days());
        $this->assertDatabaseHas('audit_logs', ['action' => 'leave.requested']);
    }

    public function test_reason_is_required(): void
    {
        $this->actingAs($this->staff)
            ->from('/leave')
            ->post('/leave', [
                'leave_type' => 'annual',
                'starts_on' => $this->inDays(5),
                'ends_on' => $this->inDays(6),
                'reason' => '',
            ])
            ->assertRedirect('/leave')
            ->assertSessionHasErrors('reason');

        $this->assertSame(0, LeaveRequest::query()->count());
    }

    public function test_overlapping_leave_is_rejected(): void
    {
        LeaveRequest::query()->create([
            'user_id' => $this->staff->id,
            'leave_type' => 'annual',
            'starts_on' => $this->inDays(5),
            'ends_on' => $this->inDays(9),
            'reason' => 'Existing',
            'status' => 'pending',
        ]);

        $this->actingAs($this->staff)
            ->from('/leave')
            ->post('/leave', [
                'leave_type' => 'sick',
                'starts_on' => $this->inDays(8),
                'ends_on' => $this->inDays(10),
                'reason' => 'Overlap',
            ])
            ->assertRedirect('/leave')
            ->assertSessionHasErrors('starts_on');

        $this->assertSame(1, LeaveRequest::query()->count());
    }

    public function test_manager_approves_and_reviewer_is_recorded(): void
    {
        $leave = $this->leaveFor($this->staff, 'pending');

        $this->actingAs($this->manager)
            ->patch("/leave/{$leave->id}/approve")
            ->assertRedirect(route('leave.index'));

        $leave->refresh();

        $this->assertSame('approved', $leave->status);
        $this->assertSame($this->manager->id, $leave->reviewed_by);
        $this->assertNotNull($leave->reviewed_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'leave.approved']);
    }

    public function test_staff_cannot_approve(): void
    {
        $leave = $this->leaveFor($this->staff, 'pending');

        $this->actingAs($this->staff)
            ->patch("/leave/{$leave->id}/approve")
            ->assertForbidden();

        $this->assertSame('pending', $leave->fresh()->status);
    }

    public function test_staff_cancels_their_own_pending_leave(): void
    {
        $leave = $this->leaveFor($this->staff, 'pending');

        $this->actingAs($this->staff)
            ->patch("/leave/{$leave->id}/cancel")
            ->assertRedirect(route('leave.index'));

        $this->assertSame('cancelled', $leave->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'leave.cancelled']);
    }

    public function test_staff_cannot_cancel_another_users_leave(): void
    {
        $leave = $this->leaveFor($this->northStaff, 'pending');

        $this->actingAs($this->staff)
            ->patch("/leave/{$leave->id}/cancel")
            ->assertForbidden();

        $this->assertSame('pending', $leave->fresh()->status);
    }

    public function test_manager_cannot_review_another_branch_request(): void
    {
        $leave = $this->leaveFor($this->northStaff, 'pending');

        $this->actingAs($this->manager)
            ->patch("/leave/{$leave->id}/approve")
            ->assertForbidden();

        $this->actingAs($this->manager)
            ->patch("/leave/{$leave->id}/reject")
            ->assertForbidden();
    }

    public function test_manager_cannot_review_their_own_leave(): void
    {
        $leave = $this->leaveFor($this->manager, 'pending');

        $this->actingAs($this->manager)
            ->patch("/leave/{$leave->id}/approve")
            ->assertForbidden();
    }

    public function test_an_already_reviewed_request_cannot_be_approved_again(): void
    {
        $leave = $this->leaveFor($this->staff, 'approved');

        $this->actingAs($this->manager)
            ->from('/leave')
            ->patch("/leave/{$leave->id}/approve")
            ->assertRedirect('/leave')
            ->assertSessionHasErrors('leave');
    }

    public function test_approval_cancels_overlapping_shifts_and_marks_the_roster_on_leave(): void
    {
        $overlapping = Shift::query()->create([
            'user_id' => $this->staff->id,
            'branch_id' => $this->main->id,
            'starts_at' => $this->inDays(5).' 08:00:00',
            'ends_at' => $this->inDays(5).' 16:00:00',
        ]);

        $unrelated = Shift::query()->create([
            'user_id' => $this->staff->id,
            'branch_id' => $this->main->id,
            'starts_at' => $this->inDays(10).' 08:00:00',
            'ends_at' => $this->inDays(10).' 16:00:00',
        ]);

        $leave = $this->leaveFor($this->staff, 'pending');

        $this->actingAs($this->manager)
            ->patch("/leave/{$leave->id}/approve")
            ->assertRedirect(route('leave.index'))
            ->assertSessionHas('status', fn (string $message) => str_contains($message, 'removed from the schedule'));

        $this->assertSame('cancelled', $overlapping->fresh()->status);
        $this->assertSame('scheduled', $unrelated->fresh()->status);
        $this->assertNull($leave->fresh()->manager_notes);

        $this->actingAs($this->manager)
            ->get('/schedule?week='.$this->inDays(5))
            ->assertOk()
            ->assertSee('On leave')
            ->assertSee('Cover needed')
            ->assertSee('Assign replacement');
    }

    public function test_a_shift_cancelled_by_leave_can_be_reassigned_once(): void
    {
        $shift = Shift::query()->create([
            'user_id' => $this->staff->id,
            'branch_id' => $this->main->id,
            'starts_at' => $this->inDays(5).' 08:00:00',
            'ends_at' => $this->inDays(5).' 16:00:00',
        ]);

        $leave = $this->leaveFor($this->staff, 'pending');

        $this->actingAs($this->manager)
            ->patch("/leave/{$leave->id}/approve")
            ->assertRedirect(route('leave.index'));

        $replacement = $this->user('staff', $this->main->id, 'replacement@axcess.test');

        $this->actingAs($this->manager)
            ->post("/schedule/{$shift->id}/reassign", [
                'replacement_user_id' => $replacement->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('shifts', [
            'user_id' => $replacement->id,
            'status' => 'scheduled',
            'starts_at' => $this->inDays(5).' 08:00:00',
        ]);

        $this->actingAs($this->manager)
            ->post("/schedule/{$shift->id}/reassign", [
                'replacement_user_id' => $this->northStaff->id,
            ])
            ->assertNotFound();
    }

    public function test_manager_only_sees_their_branch_on_the_index(): void
    {
        $this->leaveFor($this->staff, 'pending');
        $this->leaveFor($this->northStaff, 'pending');

        $this->actingAs($this->manager)
            ->get('/leave')
            ->assertOk()
            ->assertSee($this->staff->name)
            ->assertDontSee($this->northStaff->name);
    }

    public function test_staff_only_sees_their_own_requests(): void
    {
        $this->leaveFor($this->staff, 'pending');
        $this->leaveFor($this->northStaff, 'pending');

        $this->actingAs($this->staff)
            ->get('/leave')
            ->assertOk()
            ->assertSee($this->staff->name)
            ->assertDontSee($this->northStaff->name);
    }

    public function test_admin_self_approval_is_marked_in_the_audit_log(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@axcess.test',
            'password' => 'password',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $leave = LeaveRequest::query()->create([
            'user_id' => $admin->id,
            'leave_type' => 'annual',
            'starts_on' => $this->inDays(5),
            'ends_on' => $this->inDays(6),
            'reason' => 'Admin trip',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->patch("/leave/{$leave->id}/approve")
            ->assertRedirect(route('leave.index'));

        $log = \App\Models\AuditLog::query()
            ->where('action', 'leave.approved')
            ->where('auditable_id', $leave->id)
            ->firstOrFail();

        $this->assertSame('self-approved', $log->reason);
    }

    public function test_reviewing_someone_elses_leave_has_no_self_reason(): void
    {
        $leave = $this->leaveFor($this->staff, 'pending');

        $this->actingAs($this->manager)
            ->patch("/leave/{$leave->id}/approve")
            ->assertRedirect(route('leave.index'));

        $log = \App\Models\AuditLog::query()
            ->where('action', 'leave.approved')
            ->where('auditable_id', $leave->id)
            ->firstOrFail();

        $this->assertNull($log->reason);
    }

    private function inDays(int $days): string
    {
        return Carbon::today()->addDays($days)->toDateString();
    }

    private function leaveFor(User $user, string $status): LeaveRequest
    {
        return LeaveRequest::query()->create([
            'user_id' => $user->id,
            'leave_type' => 'annual',
            'starts_on' => $this->inDays(5),
            'ends_on' => $this->inDays(7),
            'reason' => 'Test',
            'status' => $status,
        ]);
    }

    private function user(string $role, int $branchId, string $email): User
    {
        return User::query()->create([
            'name' => ucfirst($role).' '.uniqid(),
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'branch_id' => $branchId,
            'status' => 'active',
        ]);
    }
}
