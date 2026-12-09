<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Position;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftTest extends TestCase
{
    use RefreshDatabase;

    private Branch $main;

    private Branch $north;

    private User $manager;

    private User $northManager;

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

        $mainDept = Department::query()->create([
            'branch_id' => $this->main->id, 'name' => 'General Medicine', 'code' => 'GEN',
        ]);

        $northDept = Department::query()->create([
            'branch_id' => $this->north->id, 'name' => 'General Medicine', 'code' => 'GEN',
        ]);

        $doctor = Position::query()->create(['name' => 'Doctor', 'slug' => 'doctor', 'is_clinical' => true]);

        $this->manager = $this->user('manager', $this->main->id, 'main.manager@axcess.test', 'Main Manager', $mainDept->id, $doctor->id);
        $this->northManager = $this->user('manager', $this->north->id, 'north.manager@axcess.test', 'North Manager', $northDept->id, $doctor->id);
        $this->staff = $this->user('staff', $this->main->id, 'main.staff@axcess.test', 'Main Staff', $mainDept->id, $doctor->id);
        $this->northStaff = $this->user('staff', $this->north->id, 'north.staff@axcess.test', 'North Staff', $northDept->id, $doctor->id);
    }

    public function test_overnight_shift_rolls_end_to_the_next_day(): void
    {
        $this->actingAs($this->manager)
            ->post('/schedule', [
                'branch_id' => $this->main->id,
                'user_id' => $this->staff->id,
                'date' => '2026-12-07',
                'start_time' => '22:00',
                'end_time' => '08:00',
            ])
            ->assertRedirect();

        $shift = Shift::query()->firstOrFail();

        $this->assertSame('2026-12-07 22:00:00', $shift->starts_at->toDateTimeString());
        $this->assertSame('2026-12-08 08:00:00', $shift->ends_at->toDateTimeString());
        $this->assertTrue($shift->isOvernight());
    }

    public function test_break_on_an_overnight_shift_lands_after_midnight(): void
    {
        $this->actingAs($this->manager)
            ->post('/schedule', [
                'branch_id' => $this->main->id,
                'user_id' => $this->staff->id,
                'date' => '2026-12-07',
                'start_time' => '22:00',
                'end_time' => '08:00',
                'break_start' => '02:00',
                'break_end' => '03:00',
            ])
            ->assertRedirect();

        $break = Shift::query()->firstOrFail()->breaks()->firstOrFail();

        $this->assertSame('2026-12-08 02:00:00', $break->starts_at->toDateTimeString());
        $this->assertSame('2026-12-08 03:00:00', $break->ends_at->toDateTimeString());
    }

    public function test_break_outside_the_shift_is_rejected(): void    {
        $this->actingAs($this->manager)
            ->from('/schedule/create')
            ->post('/schedule', [
                'branch_id' => $this->main->id,
                'user_id' => $this->staff->id,
                'date' => '2026-12-07',
                'start_time' => '08:00',
                'end_time' => '16:00',
                'break_start' => '17:00',
                'break_end' => '18:00',
            ])
            ->assertRedirect('/schedule/create')
            ->assertSessionHasErrors('break_start');

        $this->assertSame(0, Shift::query()->count());
    }

    public function test_cross_branch_staff_assignment_is_rejected(): void
    {
        $this->actingAs($this->manager)
            ->from('/schedule/create')
            ->post('/schedule', [
                'branch_id' => $this->main->id,
                'user_id' => $this->northStaff->id,
                'date' => '2026-12-07',
                'start_time' => '08:00',
                'end_time' => '16:00',
            ])
            ->assertRedirect('/schedule/create')
            ->assertSessionHasErrors('user_id');

        $this->assertSame(0, Shift::query()->count());
    }

    public function test_manager_cannot_edit_a_shift_in_another_branch(): void
    {
        $shift = $this->shiftFor($this->northStaff, $this->north, '2026-12-07 09:00', '2026-12-07 17:00');

        $this->actingAs($this->manager)->get("/schedule/{$shift->id}/edit")->assertForbidden();
        $this->actingAs($this->manager)->delete("/schedule/{$shift->id}")->assertForbidden();
    }

    public function test_staff_only_sees_their_own_shifts(): void
    {
        $this->shiftFor($this->staff, $this->main, '2026-12-07 08:00', '2026-12-07 16:00');
        $this->shiftFor($this->user('staff', $this->main->id, 'other@axcess.test', 'Other Person'), $this->main, '2026-12-07 09:00', '2026-12-07 17:00');

        $this->actingAs($this->staff)
            ->get('/schedule?week=2026-12-07')
            ->assertOk()
            ->assertSee('Main Staff')
            ->assertDontSee('Other Person');
    }

    public function test_manager_sees_the_whole_branch(): void
    {
        $this->shiftFor($this->staff, $this->main, '2026-12-07 08:00', '2026-12-07 16:00');
        $this->shiftFor($this->northStaff, $this->north, '2026-12-07 09:00', '2026-12-07 17:00');

        $this->actingAs($this->manager)
            ->get('/schedule?week=2026-12-07')
            ->assertOk()
            ->assertSee('Main Staff')
            ->assertDontSee('North Staff');
    }

    public function test_manager_view_choice_persists_for_the_branch(): void
    {
        $this->actingAs($this->manager)->get('/schedule?view=month')->assertOk();

        $this->assertSame('month', $this->main->fresh()->schedule_view);

        // A different user of the same branch now opens the schedule.
        $this->actingAs($this->staff)->get('/schedule')->assertOk();

        $this->assertSame('month', $this->main->fresh()->schedule_view);
    }

    public function test_staff_view_choice_does_not_change_the_branch_default(): void
    {
        $this->actingAs($this->staff)->get('/schedule?view=month')->assertOk();

        $this->assertSame('week', $this->main->fresh()->schedule_view);
        $this->assertSame('month', session('schedule_view'));

        $this->actingAs($this->manager)->get('/schedule')->assertOk();
        $this->assertSame('week', $this->main->fresh()->schedule_view);
    }

    public function test_shift_create_update_and_delete_are_audited(): void
    {
        $this->actingAs($this->manager)->post('/schedule', [
            'branch_id' => $this->main->id,
            'user_id' => $this->staff->id,
            'date' => '2026-12-07',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'break_start' => '12:00',
            'break_end' => '13:00',
        ])->assertRedirect();

        $shift = Shift::query()->firstOrFail();

        $this->assertSame(1, $shift->breaks()->count());

        $this->actingAs($this->manager)->put("/schedule/{$shift->id}", [
            'branch_id' => $this->main->id,
            'user_id' => $this->staff->id,
            'date' => '2026-12-07',
            'start_time' => '09:00',
            'end_time' => '17:00',
        ])->assertRedirect();

        $this->assertSame(0, $shift->fresh()->breaks()->count());

        $this->actingAs($this->manager)->delete("/schedule/{$shift->id}")->assertRedirect();

        $this->assertNull(Shift::query()->find($shift->id));

        $this->assertDatabaseHas('audit_logs', ['action' => 'shift.created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shift.updated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shift.deleted']);
    }

    public function test_staff_cannot_access_shift_management_routes(): void
    {
        $this->actingAs($this->staff)->get('/schedule/create')->assertForbidden();

        $this->actingAs($this->staff)->post('/schedule', [
            'branch_id' => $this->main->id,
            'user_id' => $this->staff->id,
            'date' => '2026-12-07',
            'start_time' => '08:00',
            'end_time' => '16:00',
        ])->assertForbidden();
    }

    private function shiftFor(User $user, Branch $branch, string $start, string $end): Shift
    {
        return Shift::query()->create([
            'user_id' => $user->id,
            'branch_id' => $branch->id,
            'starts_at' => $start,
            'ends_at' => $end,
        ]);
    }

    private function user(string $role, int $branchId, string $email, string $name, ?int $dept = null, ?int $pos = null): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'branch_id' => $branchId,
            'department_id' => $dept,
            'position_id' => $pos,
            'status' => 'active',
        ]);
    }
}
