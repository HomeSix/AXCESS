<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PositionSeeder::class);
    }

    public function test_admin_can_create_a_branch_and_it_is_provisioned(): void
    {
        $this->actingAs($this->admin())
            ->post('/branches', [
                'name' => 'South Clinic',
                'code' => 'south',
                'address' => '5 Jalan Selatan, Muar',
                'opens_at' => '08:00',
                'closes_at' => '20:00',
            ])
            ->assertRedirect(route('dashboard'));

        $branch = Branch::query()->where('code', 'SOUTH')->firstOrFail();

        $this->assertSame('South Clinic', $branch->name);
        $this->assertSame(1, $branch->departments()->count());
        $this->assertSame(2, $branch->staffingRequirements()->count());
        $this->assertSame(3, $branch->shiftTemplates()->count());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'branch.created',
            'auditable_type' => $branch->getMorphClass(),
            'auditable_id' => $branch->id,
        ]);
    }

    public function test_duplicate_code_is_rejected(): void
    {
        Branch::query()->create([
            'name' => 'Main Clinic',
            'code' => 'MAIN',
            'opens_at' => '08:00',
            'closes_at' => '22:00',
        ]);

        $this->actingAs($this->admin())
            ->from('/branches/create')
            ->post('/branches', [
                'name' => 'Another Main',
                'code' => 'main',
                'opens_at' => '08:00',
                'closes_at' => '22:00',
            ])
            ->assertRedirect('/branches/create')
            ->assertSessionHasErrors('code');
    }

    public function test_code_is_normalised_to_uppercase(): void
    {
        $this->actingAs($this->admin())
            ->post('/branches', [
                'name' => 'East Clinic',
                'code' => '  east  ',
                'opens_at' => '08:00',
                'closes_at' => '18:00',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('branches', ['code' => 'EAST']);
    }

    public function test_admin_can_update_a_branch_and_it_is_audited(): void
    {
        $branch = Branch::query()->create([
            'name' => 'Main Clinic',
            'code' => 'MAIN',
            'opens_at' => '08:00',
            'closes_at' => '22:00',
        ]);

        $this->actingAs($this->admin())
            ->put("/branches/{$branch->id}", [
                'name' => 'Main Clinic (HQ)',
                'code' => 'MAIN',
                'address' => 'Updated address',
                'opens_at' => '07:00',
                'closes_at' => '23:00',
                'is_24_hours' => '1',
            ])
            ->assertRedirect(route('dashboard'));

        $branch->refresh();

        $this->assertSame('Main Clinic (HQ)', $branch->name);
        $this->assertTrue($branch->is_24_hours);

        $log = AuditLog::query()->where('action', 'branch.updated')->firstOrFail();

        $this->assertSame('Main Clinic', $log->old_values['name']);
        $this->assertSame('Main Clinic (HQ)', $log->new_values['name']);
    }

    public function test_non_admin_cannot_create_or_update_branches(): void
    {
        $manager = User::query()->create([
            'name' => 'Manager',
            'email' => 'manager@example.test',
            'password' => 'password',
            'role' => 'manager',
        ]);

        $this->actingAs($manager)->get('/branches/create')->assertForbidden();

        $this->actingAs($manager)->post('/branches', [
            'name' => 'Nope',
            'code' => 'NOPE',
            'opens_at' => '08:00',
            'closes_at' => '18:00',
        ])->assertForbidden();
    }

    private function admin(): User
    {
        return User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password',
            'role' => 'admin',
        ]);
    }
}
