<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Position;
use App\Models\SchedulingRule;
use App\Models\Shift;
use App\Models\StaffingRequirement;
use App\Models\User;
use App\Services\CoverageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CoverageTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private Department $department;

    private Position $doctor;

    private Position $nurse;

    private CoverageService $coverage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::query()->create([
            'name' => 'Main Clinic',
            'code' => 'MAIN',
            'opens_at' => '08:00',
            'closes_at' => '22:00',
            'is_24_hours' => false,
        ]);

        $this->department = Department::query()->create([
            'branch_id' => $this->branch->id,
            'name' => 'General Medicine',
            'code' => 'GEN',
        ]);

        $this->doctor = Position::query()->create(['name' => 'Doctor', 'slug' => 'doctor', 'is_clinical' => true]);
        $this->nurse = Position::query()->create(['name' => 'Nurse', 'slug' => 'nurse', 'is_clinical' => true]);

        SchedulingRule::query()->create([
            'branch_id' => null,
            'default_shift_minutes' => 600,
            'break_minutes' => 60,
            'min_shift_minutes' => 240,
            'max_shift_minutes' => 720,
        ]);

        StaffingRequirement::query()->create([
            'branch_id' => $this->branch->id,
            'department_id' => null,
            'position_id' => $this->doctor->id,
            'normal_min' => 1,
            'break_min' => 1,
        ]);

        StaffingRequirement::query()->create([
            'branch_id' => $this->branch->id,
            'department_id' => null,
            'position_id' => $this->nurse->id,
            'normal_min' => 2,
            'break_min' => 1,
        ]);

        $this->coverage = app(CoverageService::class);
    }

    public function test_full_morning_and_evening_coverage_is_ok(): void
    {
        // Doctor 08–22, two nurses 08–22, staggered breaks so at least one works.
        $this->shift($this->doctor, '08:00', '22:00');
        $this->shift($this->nurse, '08:00', '22:00', '12:00', '13:00');
        $this->shift($this->nurse, '08:00', '22:00', '13:00', '14:00');

        $summary = $this->coverage->summary($this->branch->id, $this->day());

        $this->assertTrue($summary['ok'], $this->describe($summary));
        $this->assertCount(0, $summary['violations']);
    }

    public function test_lone_nurse_break_violates_the_break_floor(): void
    {
        // Only one nurse on duty: while she breaks, nobody is working.
        $this->shift($this->doctor, '08:00', '22:00');
        $this->shift($this->nurse, '08:00', '22:00', '12:00', '13:00');

        $summary = $this->coverage->summary($this->branch->id, $this->day());

        // The two-nurse normal minimum is missed all day, but the break floor is
        // what matters here: at 12:00 coverage drops to zero nurses.
        $breakViolations = array_values(array_filter(
            $summary['violations'],
            fn (array $slot) => $slot['time']->format('H:i') === '12:00'
        ));

        $this->assertNotEmpty($breakViolations);
        $this->assertSame(0, $breakViolations[0]['working']['nurse'] ?? 0);
        $this->assertStringContainsString('Nurse: 0 working, 1 required during break', implode(' ', $breakViolations[0]['messages']));
    }

    public function test_break_floor_never_drops_below_one_even_if_misconfigured(): void
    {
        // break_min = 0 would allow nobody working during a break; we clamp to 1.
        StaffingRequirement::query()
            ->where('position_id', $this->nurse->id)
            ->update(['normal_min' => 1, 'break_min' => 0]);

        $this->shift($this->doctor, '08:00', '22:00');
        $this->shift($this->nurse, '08:00', '22:00', '12:00', '13:00');

        $summary = $this->coverage->summary($this->branch->id, $this->day());

        $slot = collect($summary['slots'])->first(fn (array $slot) => $slot['time']->format('H:i') === '12:00');

        $this->assertFalse($slot['ok']);
        $this->assertStringContainsString('1 required', implode(' ', $slot['messages']));
    }

    public function test_a_position_with_normal_min_zero_is_not_required(): void
    {
        StaffingRequirement::query()
            ->where('position_id', $this->nurse->id)
            ->update(['normal_min' => 0, 'break_min' => 0]);

        $this->shift($this->doctor, '08:00', '22:00');
        $this->shift($this->nurse, '08:00', '22:00', '12:00', '13:00');

        $summary = $this->coverage->summary($this->branch->id, $this->day());

        $this->assertTrue($summary['ok']);
    }

    public function test_break_min_cannot_exceed_normal_min(): void
    {
        StaffingRequirement::query()
            ->where('position_id', $this->nurse->id)
            ->update(['normal_min' => 1, 'break_min' => 5]);

        $this->shift($this->nurse, '08:00', '22:00', '12:00', '13:00');

        $slot = collect($this->coverage->forDate($this->branch->id, $this->day()))
            ->first(fn (array $slot) => $slot['time']->format('H:i') === '12:00');

        // Clamped to the normal minimum (1), not 5.
        $this->assertStringContainsString('1 required', implode(' ', $slot['messages']));
    }

    public function test_overlapping_shift_is_rejected(): void
    {
        $staff = $this->userWithPosition($this->doctor);

        Shift::query()->create([
            'user_id' => $staff->id,
            'branch_id' => $this->branch->id,
            'starts_at' => '2026-01-05 08:00:00',
            'ends_at' => '2026-01-05 18:00:00',
        ]);

        $errors = $this->coverage->validateShift([
            'user_id' => $staff->id,
            'branch_id' => $this->branch->id,
            'starts_at' => '2026-01-05 17:00:00',
            'ends_at' => '2026-01-06 02:00:00',
        ]);

        $this->assertStringContainsString('overlapping', implode(' ', $errors));
    }

    public function test_a_shift_can_overlap_itself_when_ignored(): void
    {
        $staff = $this->userWithPosition($this->doctor);

        $shift = Shift::query()->create([
            'user_id' => $staff->id,
            'branch_id' => $this->branch->id,
            'starts_at' => '2026-01-05 08:00:00',
            'ends_at' => '2026-01-05 18:00:00',
        ]);

        $errors = $this->coverage->validateShift([
            'user_id' => $staff->id,
            'branch_id' => $this->branch->id,
            'starts_at' => '2026-01-05 08:00:00',
            'ends_at' => '2026-01-05 18:00:00',
        ], $shift->id);

        $this->assertSame([], $errors);
    }

    public function test_too_short_shift_is_rejected(): void
    {
        $errors = $this->coverage->validateShift([
            'user_id' => $this->userWithPosition($this->doctor)->id,
            'branch_id' => $this->branch->id,
            'starts_at' => '2026-01-05 08:00:00',
            'ends_at' => '2026-01-05 10:00:00',
        ]);

        $this->assertStringContainsString('shorter', implode(' ', $errors));
    }

    public function test_too_long_shift_is_rejected(): void
    {
        $errors = $this->coverage->validateShift([
            'user_id' => $this->userWithPosition($this->doctor)->id,
            'branch_id' => $this->branch->id,
            'starts_at' => '2026-01-05 06:00:00',
            'ends_at' => '2026-01-05 20:00:00',
        ]);

        $this->assertStringContainsString('longer', implode(' ', $errors));
    }

    public function test_overnight_shift_only_counts_inside_opening_hours(): void
    {
        // Branch open 08:00–22:00; a 22:00–08:00 shift contributes nothing to coverage.
        $this->shift($this->doctor, '08:00', '22:00');
        $this->shift($this->nurse, '08:00', '22:00');
        $this->shift($this->nurse, '08:00', '22:00');
        $this->shift($this->nurse, '22:00', '08:00');

        $summary = $this->coverage->summary($this->branch->id, $this->day());

        $this->assertTrue($summary['ok']);
        $this->assertSame(1, $summary['slots'][0]['on_shift']['doctor'] ?? 0);
        $this->assertSame(2, $summary['slots'][0]['on_shift']['nurse'] ?? 0);
    }

    public function test_overtime_counts_hours_outside_the_opening_window(): void
    {
        // 06:00–16:00 with a 12:00–13:00 break → 9 worked hours, 2 of them before 08:00.
        $shift = $this->shift($this->doctor, '06:00', '16:00', '12:00', '13:00');

        $this->assertSame(120, $this->coverage->overtimeMinutes($shift->load('breaks')));
    }

    public function test_a_24_hour_branch_has_no_overtime(): void
    {
        $this->branch->update(['is_24_hours' => true]);

        $shift = $this->shift($this->doctor, '22:00', '08:00');

        $this->assertSame(0, $this->coverage->overtimeMinutes($shift->load('breaks')));
    }

    private function day(): Carbon
    {
        return Carbon::parse('2026-01-05');
    }

    private function shift(Position $position, string $start, string $end, ?string $breakStart = null, ?string $breakEnd = null): Shift
    {
        $user = $this->userWithPosition($position);

        $startsAt = Carbon::parse('2026-01-05 '.$start);
        $endsAt = Carbon::parse('2026-01-05 '.$end);

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            $endsAt->addDay();
        }

        $shift = Shift::query()->create([
            'user_id' => $user->id,
            'branch_id' => $this->branch->id,
            'department_id' => $this->department->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ]);

        if ($breakStart !== null && $breakEnd !== null) {
            $breakFrom = Carbon::parse('2026-01-05 '.$breakStart);
            $breakTo = Carbon::parse('2026-01-05 '.$breakEnd);

            if ($breakTo->lessThanOrEqualTo($breakFrom)) {
                $breakTo->addDay();
            }

            if ($breakFrom->lessThan($startsAt)) {
                $breakFrom->addDay();
                $breakTo->addDay();
            }

            $shift->breaks()->create([
                'starts_at' => $breakFrom,
                'ends_at' => $breakTo,
                'type' => 'rest',
            ]);
        }

        return $shift;
    }

    private function userWithPosition(Position $position): User
    {
        return User::query()->create([
            'name' => ucfirst($position->slug).' '.uniqid(),
            'email' => $position->slug.'.'.uniqid().'@axcess.test',
            'password' => 'password',
            'role' => 'staff',
            'branch_id' => $this->branch->id,
            'department_id' => $this->department->id,
            'position_id' => $position->id,
            'status' => 'active',
        ]);
    }

    private function describe(array $summary): string
    {
        return implode(' | ', array_map(
            fn (array $slot) => $slot['time']->format('H:i').': '.implode(', ', $slot['messages']),
            array_slice($summary['violations'], 0, 3),
        ));
    }
}
