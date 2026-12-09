<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    private Branch $main;

    private Branch $north;

    private Department $mainDept;

    private Department $northDept;

    private Position $doctor;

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

        $this->northDept = Department::query()->create([
            'branch_id' => $this->north->id, 'name' => 'General Medicine', 'code' => 'GEN',
        ]);

        $this->doctor = Position::query()->create([
            'name' => 'Doctor', 'slug' => 'doctor', 'is_clinical' => true,
        ]);
    }

    public function test_manager_creates_staff_forced_to_own_branch_and_role(): void
    {
        $manager = $this->user('manager', $this->main->id);

        $this->actingAs($manager)
            ->post('/staff', [
                'name' => 'New Nurse',
                'email' => 'new.nurse@axcess.test',
                'password' => 'password123',
                'role' => 'admin',          // must be ignored
                'branch_id' => $this->north->id, // must be ignored
                'department_id' => $this->mainDept->id,
                'position_id' => $this->doctor->id,
                'employment_type' => 'full_time',
                'status' => 'inactive',     // must be ignored
            ])
            ->assertRedirect(route('staff.index'));

        $created = User::query()->where('email', 'new.nurse@axcess.test')->firstOrFail();

        $this->assertSame('staff', $created->role);
        $this->assertSame($this->main->id, $created->branch_id);
        $this->assertSame('active', $created->status);
        $this->assertTrue(password_verify('password123', $created->password));

        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.created', 'auditable_id' => $created->id]);
    }

    public function test_manager_cannot_edit_or_delete_a_manager_or_cross_branch_staff(): void
    {
        $manager = $this->user('manager', $this->main->id);
        $otherManager = $this->user('manager', $this->main->id, 'other.manager@axcess.test');
        $crossBranchStaff = $this->user('staff', $this->north->id, 'north.staff@axcess.test');

        $this->actingAs($manager)->get("/staff/{$otherManager->id}/edit")->assertForbidden();
        $this->actingAs($manager)->delete("/staff/{$otherManager->id}")->assertForbidden();

        $this->actingAs($manager)->get("/staff/{$crossBranchStaff->id}/edit")->assertForbidden();
        $this->actingAs($manager)->delete("/staff/{$crossBranchStaff->id}")->assertForbidden();
    }

    public function test_duplicate_email_and_employee_no_are_rejected(): void
    {
        $admin = $this->user('admin');

        $existing = $this->user('staff', $this->main->id, 'exists@axcess.test');
        $existing->forceFill(['employee_no' => 'EMP-100'])->save();

        $this->actingAs($admin)
            ->from('/staff/create')
            ->post('/staff', [
                'name' => 'Duplicate',
                'email' => 'exists@axcess.test',
                'password' => 'password123',
                'role' => 'staff',
                'branch_id' => $this->main->id,
                'employee_no' => 'EMP-100',
                'employment_type' => 'full_time',
                'status' => 'active',
            ])
            ->assertRedirect('/staff/create')
            ->assertSessionHasErrors(['email', 'employee_no']);
    }

    public function test_user_cannot_delete_themselves(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)
            ->delete("/staff/{$admin->id}")
            ->assertSessionHasErrors('staff');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_department_from_another_branch_is_rejected(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)
            ->from('/staff/create')
            ->post('/staff', [
                'name' => 'Mismatch',
                'email' => 'mismatch@axcess.test',
                'password' => 'password123',
                'role' => 'staff',
                'branch_id' => $this->main->id,
                'department_id' => $this->northDept->id,
                'employment_type' => 'full_time',
                'status' => 'active',
            ])
            ->assertRedirect('/staff/create')
            ->assertSessionHasErrors('department_id');
    }

    public function test_admin_can_create_any_role(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)
            ->post('/staff', [
                'name' => 'Second Manager',
                'email' => 'second.manager@axcess.test',
                'password' => 'password123',
                'role' => 'manager',
                'branch_id' => $this->north->id,
                'employment_type' => 'part_time',
                'status' => 'active',
            ])
            ->assertRedirect(route('staff.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'second.manager@axcess.test',
            'role' => 'manager',
            'branch_id' => $this->north->id,
            'employment_type' => 'part_time',
        ]);
    }

    public function test_manager_index_only_lists_their_own_branch(): void
    {
        $manager = $this->user('manager', $this->main->id);
        $this->user('staff', $this->north->id, 'north.person@axcess.test');

        $this->actingAs($manager)
            ->get('/staff')
            ->assertOk()
            ->assertDontSee('north.person@axcess.test');
    }

    public function test_managers_cannot_change_role_or_branch_on_update(): void
    {
        $manager = $this->user('manager', $this->main->id);
        $staff = $this->user('staff', $this->main->id, 'promote.me@axcess.test');

        $this->actingAs($manager)
            ->put("/staff/{$staff->id}", [
                'name' => 'Promoted',
                'email' => 'promote.me@axcess.test',
                'role' => 'admin',
                'branch_id' => $this->north->id,
                'employment_type' => 'full_time',
            ])
            ->assertRedirect(route('staff.index'));

        $staff->refresh();

        $this->assertSame('staff', $staff->role);
        $this->assertSame($this->main->id, $staff->branch_id);
        $this->assertSame('Promoted', $staff->name);
    }

    public function test_password_is_optional_on_update_and_never_audited(): void
    {
        $admin = $this->user('admin');
        $staff = $this->user('staff', $this->main->id, 'keep.pass@axcess.test');
        $hash = $staff->password;

        $this->actingAs($admin)
            ->put("/staff/{$staff->id}", [
                'name' => 'Renamed',
                'email' => 'keep.pass@axcess.test',
                'password' => '',
                'role' => 'staff',
                'branch_id' => $this->main->id,
                'employment_type' => 'full_time',
                'status' => 'active',
            ])
            ->assertRedirect(route('staff.index'));

        $staff->refresh();

        $this->assertSame($hash, $staff->password);

        $log = \App\Models\AuditLog::query()->where('action', 'staff.updated')->firstOrFail();

        $this->assertArrayNotHasKey('password', $log->new_values ?? []);
        $this->assertArrayNotHasKey('password', $log->old_values ?? []);
    }

    private function user(string $role, ?int $branchId = null, string $email = 'actor@axcess.test'): User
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
