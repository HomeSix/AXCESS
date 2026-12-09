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

class ShiftValidationTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private User $manager;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::query()->create([
            'name' => 'Main Clinic', 'code' => 'MAIN', 'opens_at' => '08:00', 'closes_at' => '22:00',
        ]);

        SchedulingRule::query()->create([
            'branch_id' => null,
            'min_shift_minutes' => 240,
            'max_shift_minutes' => 720,
            'default_shift_minutes' => 600,
            'break_minutes' => 60,
        ]);

        $position = Position::query()->create(['name' => 'Doctor', 'slug' => 'doctor', 'is_clinical' => true]);

        $this->manager = User::query()->create([
            'name' => 'Manager', 'email' => 'manager@axcess.test', 'password' => 'password',
            'role' => 'manager', 'branch_id' => $this->branch->id, 'status' => 'active',
        ]);

        $this->staff = User::query()->create([
            'name' => 'Doctor One', 'email' => 'doctor@axcess.test', 'password' => 'password',
            'role' => 'staff', 'branch_id' => $this->branch->id, 'position_id' => $position->id, 'status' => 'active',
        ]);
    }

    public function test_shift_shorter_than_the_minimum_is_rejected(): void
    {
        $this->actingAs($this->manager)
            ->from('/schedule/create')
            ->post('/schedule', $this->payload('2026-01-05', '08:00', '10:00'))
            ->assertRedirect('/schedule/create')
            ->assertSessionHasErrors('shift');

        $this->assertSame(0, Shift::query()->count());
    }

    public function test_shift_longer_than_the_maximum_is_rejected(): void
    {
        $this->actingAs($this->manager)
            ->from('/schedule/create')
            ->post('/schedule', $this->payload('2026-01-05', '06:00', '20:00'))
            ->assertRedirect('/schedule/create')
            ->assertSessionHasErrors('shift');

        $this->assertSame(0, Shift::query()->count());
    }

    public function test_overlapping_shift_is_rejected_on_create(): void
    {
        Shift::query()->create([
            'user_id' => $this->staff->id,
            'branch_id' => $this->branch->id,
            'starts_at' => '2026-01-05 08:00:00',
            'ends_at' => '2026-01-05 18:00:00',
        ]);

        $this->actingAs($this->manager)
            ->from('/schedule/create')
            ->post('/schedule', $this->payload('2026-01-05', '17:00', '21:00'))
            ->assertRedirect('/schedule/create')
            ->assertSessionHasErrors('shift');

        $this->assertSame(1, Shift::query()->count());
    }

    public function test_editing_the_same_shift_does_not_overlap_itself(): void
    {
        $shift = Shift::query()->create([
            'user_id' => $this->staff->id,
            'branch_id' => $this->branch->id,
            'starts_at' => '2026-01-05 08:00:00',
            'ends_at' => '2026-01-05 18:00:00',
        ]);

        $this->actingAs($this->manager)
            ->put("/schedule/{$shift->id}", $this->payload('2026-01-05', '09:00', '19:00'))
            ->assertRedirect();

        $this->assertSame('2026-01-05 09:00:00', $shift->fresh()->starts_at->toDateTimeString());
    }

    public function test_a_valid_shift_saves(): void
    {
        $this->actingAs($this->manager)
            ->post('/schedule', $this->payload('2026-01-05', '08:00', '16:00'))
            ->assertRedirect();

        $this->assertSame(1, Shift::query()->count());
    }

    public function test_shift_overlapping_approved_leave_is_rejected(): void
    {
        LeaveRequest::query()->create([
            'user_id' => $this->staff->id,
            'leave_type' => 'annual',
            'starts_on' => '2026-01-05',
            'ends_on' => '2026-01-07',
            'status' => 'approved',
        ]);

        $this->actingAs($this->manager)
            ->from('/schedule/create')
            ->post('/schedule', $this->payload('2026-01-06', '08:00', '16:00'))
            ->assertRedirect('/schedule/create')
            ->assertSessionHasErrors('shift');

        $this->assertSame(0, Shift::query()->count());
    }

    public function test_pending_leave_does_not_block_a_shift(): void
    {
        LeaveRequest::query()->create([
            'user_id' => $this->staff->id,
            'leave_type' => 'annual',
            'starts_on' => '2026-01-06',
            'ends_on' => '2026-01-06',
            'status' => 'pending',
        ]);

        $this->actingAs($this->manager)
            ->post('/schedule', $this->payload('2026-01-06', '08:00', '16:00'))
            ->assertRedirect();

        $this->assertSame(1, Shift::query()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $date, string $start, string $end): array
    {
        return [
            'branch_id' => $this->branch->id,
            'user_id' => $this->staff->id,
            'date' => $date,
            'start_time' => $start,
            'end_time' => $end,
        ];
    }
}
