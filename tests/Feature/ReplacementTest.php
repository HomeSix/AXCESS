<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Position;
use App\Models\Replacement;
use App\Models\SchedulingRule;
use App\Models\Shift;
use App\Models\StaffingRequirement;
use App\Models\User;
use App\Services\CoverageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReplacementTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private User $manager;

    private User $absent;

    private User $replacement;

    private Position $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::query()->create([
            'name' => 'Main Clinic', 'code' => 'MAIN', 'opens_at' => '08:00', 'closes_at' => '22:00',
        ]);

        SchedulingRule::query()->create([
            'branch_id' => null, 'min_shift_minutes' => 240, 'max_shift_minutes' => 720,
            'max_weekly_minutes' => 3000, 'min_rest_minutes' => 480,
        ]);

        $this->doctor = Position::query()->create([
            'name' => 'Doctor', 'slug' => 'doctor', 'is_clinical' => true, 'leave_days' => 14,
        ]);

        StaffingRequirement::query()->create([
            'branch_id' => $this->branch->id,
            'department_id' => null,
            'position_id' => $this->doctor->id,
            'normal_min' => 1,
            'break_min' => 1,
        ]);

        $this->manager = $this->user('manager', 'manager@axcess.test', 'Manager');
        $this->absent = $this->user('staff', 'absent@axcess.test', 'Absent Doctor');
        $this->replacement = $this->user('staff', 'replacement@axcess.test', 'Replacement Doctor');
    }

    public function test_reassigning_creates_a_shift_and_cancels_the_original(): void
    {
        $shift = $this->shiftFor($this->absent);

        $this->actingAs($this->manager)
            ->post("/schedule/{$shift->id}/reassign", [
                'replacement_user_id' => $this->replacement->id,
                'reason' => 'Called in sick.',
            ])
            ->assertRedirect();

        $shift->refresh();

        $this->assertSame('cancelled', $shift->status);

        $newShift = Shift::query()->where('user_id', $this->replacement->id)->firstOrFail();

        $this->assertSame($shift->starts_at->toDateTimeString(), $newShift->starts_at->toDateTimeString());
        $this->assertSame('scheduled', $newShift->status);

        $record = Replacement::query()->firstOrFail();

        $this->assertSame($shift->id, $record->original_shift_id);
        $this->assertSame($this->absent->id, $record->absent_user_id);
        $this->assertSame($this->replacement->id, $record->replacement_user_id);
        $this->assertSame('Called in sick.', $record->reason);

        $this->assertDatabaseHas('audit_logs', ['action' => 'shift.reassigned']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'replacement.created']);
    }

    public function test_coverage_counts_the_replacement_not_the_cancelled_shift(): void
    {
        $shift = $this->shiftFor($this->absent);

        $coverage = app(CoverageService::class);

        $this->assertTrue($coverage->summary($this->branch->id, now())['ok']);

        $this->actingAs($this->manager)->post("/schedule/{$shift->id}/reassign", [
            'replacement_user_id' => $this->replacement->id,
        ])->assertRedirect();

        $summary = $coverage->summary($this->branch->id, now());

        $this->assertTrue($summary['ok']);
        $this->assertSame(1, $summary['slots'][0]['working']['doctor'] ?? 0);
    }

    public function test_a_replacement_with_an_overlapping_shift_is_rejected(): void
    {
        $shift = $this->shiftFor($this->absent);

        Shift::query()->create([
            'user_id' => $this->replacement->id,
            'branch_id' => $this->branch->id,
            'starts_at' => $shift->starts_at,
            'ends_at' => $shift->ends_at,
        ]);

        $this->actingAs($this->manager)
            ->from("/schedule/{$shift->id}/reassign")
            ->post("/schedule/{$shift->id}/reassign", [
                'replacement_user_id' => $this->replacement->id,
            ])
            ->assertRedirect("/schedule/{$shift->id}/reassign")
            ->assertSessionHasErrors('replacement_user_id');

        $this->assertSame('scheduled', $shift->fresh()->status);
        $this->assertSame(0, Replacement::query()->count());
    }

    public function test_the_absent_staff_member_cannot_replace_themselves(): void
    {
        $shift = $this->shiftFor($this->absent);

        $this->actingAs($this->manager)
            ->from("/schedule/{$shift->id}/reassign")
            ->post("/schedule/{$shift->id}/reassign", [
                'replacement_user_id' => $this->absent->id,
            ])
            ->assertRedirect("/schedule/{$shift->id}/reassign")
            ->assertSessionHasErrors('replacement_user_id');
    }

    public function test_an_already_cancelled_shift_cannot_be_reassigned_again(): void
    {
        $shift = $this->shiftFor($this->absent);
        $shift->update(['status' => 'cancelled']);

        $this->actingAs($this->manager)
            ->post("/schedule/{$shift->id}/reassign", [
                'replacement_user_id' => $this->replacement->id,
            ])
            ->assertNotFound();
    }

    public function test_staff_cannot_reassign_shifts(): void
    {
        $shift = $this->shiftFor($this->absent);

        $this->actingAs($this->replacement)
            ->get("/schedule/{$shift->id}/reassign")
            ->assertForbidden();

        $this->actingAs($this->replacement)
            ->post("/schedule/{$shift->id}/reassign", [
                'replacement_user_id' => $this->replacement->id,
            ])
            ->assertForbidden();
    }

    private function shiftFor(User $user): Shift
    {
        return Shift::query()->create([
            'user_id' => $user->id,
            'branch_id' => $this->branch->id,
            'starts_at' => now()->setTime(8, 0),
            'ends_at' => now()->setTime(22, 0),
            'status' => 'scheduled',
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
}
