<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Position;
use App\Models\StandbyDuty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StandbyTest extends TestCase
{
    use RefreshDatabase;

    private Branch $main;

    private Branch $north;

    private User $manager;

    private User $northManager;

    private User $staff;

    private User $northStaff;

    private Department $mainDept;

    protected function setUp(): void
    {
        parent::setUp();

        $this->main = Branch::query()->create([
            'name' => 'Main Clinic', 'code' => 'MAIN', 'opens_at' => '08:00', 'closes_at' => '22:00',
        ]);

        $this->north = Branch::query()->create([
            'name' => 'North Clinic', 'code' => 'NORTH', 'opens_at' => '09:00', 'closes_at' => '19:00',
        ]);

        $this->mainDept = Department::query()->create([
            'branch_id' => $this->main->id, 'name' => 'General Medicine', 'code' => 'GEN',
        ]);

        $position = Position::query()->create(['name' => 'Doctor', 'slug' => 'doctor', 'is_clinical' => true]);

        $this->manager = $this->user('manager', $this->main->id, 'manager@axcess.test', $position->id);
        $this->northManager = $this->user('manager', $this->north->id, 'north.manager@axcess.test', $position->id);
        $this->staff = $this->user('staff', $this->main->id, 'staff@axcess.test', $position->id);
        $this->northStaff = $this->user('staff', $this->north->id, 'north.staff@axcess.test', $position->id);
    }

    public function test_manager_can_create_a_standby_duty(): void
    {
        $this->actingAs($this->manager)
            ->post('/standby', [
                'branch_id' => $this->main->id,
                'user_id' => $this->staff->id,
                'department_id' => $this->mainDept->id,
                'duty_date' => '2026-02-02',
                'starts_at' => '08:00',
                'ends_at' => '18:00',
                'notes' => 'On call for emergencies',
            ])
            ->assertRedirect();

        $duty = StandbyDuty::query()->firstOrFail();

        $this->assertSame($this->staff->id, $duty->user_id);
        $this->assertSame('2026-02-02 08:00:00', $duty->starts_at->toDateTimeString());
        $this->assertDatabaseHas('audit_logs', ['action' => 'standby.created']);
    }

    public function test_staff_from_another_branch_is_rejected(): void
    {
        $this->actingAs($this->manager)
            ->from('/standby/create')
            ->post('/standby', [
                'branch_id' => $this->main->id,
                'user_id' => $this->northStaff->id,
                'duty_date' => '2026-02-02',
            ])
            ->assertRedirect('/standby/create')
            ->assertSessionHasErrors('user_id');

        $this->assertSame(0, StandbyDuty::query()->count());
    }

    public function test_end_time_before_start_time_is_rejected(): void
    {
        $this->actingAs($this->manager)
            ->from('/standby/create')
            ->post('/standby', [
                'branch_id' => $this->main->id,
                'user_id' => $this->staff->id,
                'duty_date' => '2026-02-02',
                'starts_at' => '18:00',
                'ends_at' => '08:00',
            ])
            ->assertRedirect('/standby/create')
            ->assertSessionHasErrors('ends_at');
    }

    public function test_manager_cannot_edit_another_branch_duty(): void
    {
        $duty = StandbyDuty::query()->create([
            'user_id' => $this->northStaff->id,
            'branch_id' => $this->north->id,
            'duty_date' => '2026-02-02',
            'status' => 'scheduled',
        ]);

        $this->actingAs($this->manager)->get("/standby/{$duty->id}/edit")->assertForbidden();
        $this->actingAs($this->manager)->delete("/standby/{$duty->id}")->assertForbidden();
    }

    public function test_staff_cannot_access_standby_management(): void
    {
        $this->actingAs($this->staff)->get('/standby')->assertForbidden();
        $this->actingAs($this->staff)->post('/standby', [])->assertForbidden();
    }

    public function test_manager_can_update_and_delete_a_duty(): void
    {
        $duty = StandbyDuty::query()->create([
            'user_id' => $this->staff->id,
            'branch_id' => $this->main->id,
            'duty_date' => '2026-02-02',
            'status' => 'scheduled',
        ]);

        $this->actingAs($this->manager)
            ->put("/standby/{$duty->id}", [
                'branch_id' => $this->main->id,
                'user_id' => $this->staff->id,
                'duty_date' => '2026-02-03',
                'starts_at' => '09:00',
                'ends_at' => '17:00',
            ])
            ->assertRedirect();

        $this->assertSame('2026-02-03', $duty->fresh()->duty_date->toDateString());

        $this->actingAs($this->manager)->delete("/standby/{$duty->id}")->assertRedirect();

        $this->assertNull(StandbyDuty::query()->find($duty->id));
        $this->assertDatabaseHas('audit_logs', ['action' => 'standby.updated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'standby.deleted']);
    }

    public function test_standby_appears_on_the_schedule(): void
    {
        StandbyDuty::query()->create([
            'user_id' => $this->staff->id,
            'branch_id' => $this->main->id,
            'duty_date' => '2026-02-02',
            'status' => 'scheduled',
        ]);

        $this->actingAs($this->manager)
            ->get('/schedule?week=2026-02-02')
            ->assertOk()
            ->assertDontSee('On call');

        $this->actingAs($this->manager)
            ->get('/schedule?week=2026-02-02&mode=standby')
            ->assertOk()
            ->assertSee($this->staff->name)
            ->assertSee('On call')
            ->assertSee('standby');

        $this->actingAs($this->manager)
            ->get('/schedule?view=month&month=2026-02&mode=standby')
            ->assertOk()
            ->assertSee($this->staff->name)
            ->assertSee('On call');
    }

    public function test_staff_sees_their_own_standby_on_the_combined_schedule(): void
    {
        StandbyDuty::query()->create([
            'user_id' => $this->staff->id,
            'branch_id' => $this->main->id,
            'duty_date' => '2026-02-02',
            'starts_at' => '2026-02-02 18:00:00',
            'ends_at' => '2026-02-02 22:00:00',
            'status' => 'scheduled',
        ]);

        StandbyDuty::query()->create([
            'user_id' => $this->manager->id,
            'branch_id' => $this->main->id,
            'duty_date' => '2026-02-03',
            'status' => 'scheduled',
        ]);

        $this->actingAs($this->staff)
            ->get('/schedule?week=2026-02-02')
            ->assertOk()
            ->assertSee('Standby')
            ->assertSee('18:00–22:00')
            ->assertDontSee($this->manager->name);

        $this->actingAs($this->staff)
            ->get('/schedule?view=month&month=2026-02')
            ->assertOk()
            ->assertSee('Standby')
            ->assertSee('18:00–22:00')
            ->assertDontSee($this->manager->name);
    }

    public function test_schedule_toggles_between_schedule_and_standby_and_adds_duty(): void
    {
        $this->actingAs($this->manager)
            ->get('/schedule?week=2026-02-02')
            ->assertOk()
            ->assertSee('mode=standby', false);

        $this->actingAs($this->manager)
            ->get('/schedule?week=2026-02-02&mode=standby')
            ->assertOk()
            ->assertSee('Add duty')
            ->assertSee('return=schedule', false);

        $this->actingAs($this->manager)
            ->get('/standby/create?date=2026-02-02&return=schedule')
            ->assertOk()
            ->assertSee('value="2026-02-02"', false)
            ->assertSee('name="return"', false);
    }

    public function test_standby_created_from_the_schedule_returns_to_the_schedule(): void
    {
        $this->actingAs($this->manager)
            ->post('/standby', [
                'branch_id' => $this->main->id,
                'user_id' => $this->staff->id,
                'duty_date' => '2026-02-04',
                'return' => 'schedule',
            ])
            ->assertRedirect(route('schedule.index', [
                'week' => '2026-02-04',
                'branch' => $this->main->id,
                'mode' => 'standby',
            ]));

        $this->assertDatabaseHas('standby_duties', [
            'user_id' => $this->staff->id,
            'duty_date' => '2026-02-04 00:00:00',
        ]);
    }

    private function user(string $role, int $branchId, string $email, int $positionId): User
    {
        return User::query()->create([
            'name' => ucfirst($role).' '.uniqid(),
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'branch_id' => $branchId,
            'position_id' => $positionId,
            'status' => 'active',
        ]);
    }
}
