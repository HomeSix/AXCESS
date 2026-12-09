<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\StandbyDuty;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Shift::query()->exists()) {
            $this->command?->info('Demo data already present — skipping.');
            return;
        }

        $main = Branch::query()->where('code', 'MAIN')->firstOrFail();
        $north = Branch::query()->where('code', 'NORTH')->firstOrFail();

        $users = User::query()->get()->keyBy('email');

        $mainManager = $users['manager@axcess.test'];
        $northManager = $users['north.manager@axcess.test'];

        $at = fn (Carbon $day, string $time) => $day->copy()->setTimeFromTimeString($time);

        $shift = function (User $user, Branch $branch, Carbon $starts, Carbon $ends, ?User $creator, array $breaks = []): Shift {
            $record = Shift::query()->create([
                'user_id' => $user->id,
                'branch_id' => $branch->id,
                'department_id' => $user->department_id,
                'shift_template_id' => null,
                'starts_at' => $starts,
                'ends_at' => $ends,
                'status' => 'scheduled',
                'created_by' => $creator?->id,
            ]);

            foreach ($breaks as [$breakStart, $breakEnd]) {
                $record->breaks()->create([
                    'starts_at' => $breakStart,
                    'ends_at' => $breakEnd,
                    'type' => 'rest',
                ]);
            }

            return $record;
        };

        $weekStart = now()->startOfWeek();

        for ($i = 0; $i < 5; $i++) {
            $day = $weekStart->copy()->addDays($i);

            // ── Main clinic ────────────────────────────────────────────────
            $shift($users['doctor1@axcess.test'], $main, $at($day, '08:00'), $at($day, '18:00'), $mainManager,
                [[$at($day, '13:00'), $at($day, '14:00')]]);

            $shift($users['doctor2@axcess.test'], $main, $at($day, '12:00'), $at($day, '22:00'), $mainManager,
                [[$at($day, '16:00'), $at($day, '17:00')]]);

            $shift($users['nurse1@axcess.test'], $main, $at($day, '08:00'), $at($day, '18:00'), $mainManager,
                [[$at($day, '12:00'), $at($day, '13:00')]]);

            $shift($users['nurse2@axcess.test'], $main, $at($day, '08:00'), $at($day, '18:00'), $mainManager,
                [[$at($day, '13:00'), $at($day, '14:00')]]);

            $shift($users['nurse3@axcess.test'], $main, $at($day, '12:00'), $at($day, '22:00'), $mainManager,
                [[$at($day, '17:00'), $at($day, '18:00')]]);

            $shift($users['nurse4@axcess.test'], $main, $at($day, '12:00'), $at($day, '22:00'), $mainManager,
                [[$at($day, '18:00'), $at($day, '19:00')]]);

            $shift($users['reception@axcess.test'], $main, $at($day, '08:00'), $at($day, '18:00'), $mainManager,
                [[$at($day, '12:30'), $at($day, '13:30')]]);

            // ── North clinic ───────────────────────────────────────────────
            $shift($users['north.doctor@axcess.test'], $north, $at($day, '09:00'), $at($day, '19:00'), $northManager,
                [[$at($day, '13:00'), $at($day, '14:00')]]);

            $shift($users['north.doctor2@axcess.test'], $north, $at($day, '12:00'), $at($day, '19:00'), $northManager,
                [[$at($day, '16:00'), $at($day, '17:00')]]);

            $shift($users['north.nurse1@axcess.test'], $north, $at($day, '09:00'), $at($day, '19:00'), $northManager,
                [[$at($day, '12:00'), $at($day, '13:00')]]);

            $shift($users['north.nurse2@axcess.test'], $north, $at($day, '09:00'), $at($day, '19:00'), $northManager,
                [[$at($day, '13:00'), $at($day, '14:00')]]);

            $shift($users['north.nurse3@axcess.test'], $north, $at($day, '12:00'), $at($day, '19:00'), $northManager,
                [[$at($day, '16:00'), $at($day, '17:00')]]);

            $shift($users['north.nurse4@axcess.test'], $north, $at($day, '12:00'), $at($day, '19:00'), $northManager,
                [[$at($day, '17:00'), $at($day, '18:00')]]);

            $shift($users['north.reception@axcess.test'], $north, $at($day, '09:00'), $at($day, '19:00'), $northManager,
                [[$at($day, '12:30'), $at($day, '13:30')]]);
        }

        // Saturday overnight example (Main): 22:00 → 08:00 next day.
        $saturday = $weekStart->copy()->addDays(5);
        $overnightStart = $at($saturday, '22:00');
        $overnightEnd = $overnightStart->copy()->addDay()->setTimeFromTimeString('08:00');

        $shift($users['doctor1@axcess.test'], $main, $overnightStart, $overnightEnd, $mainManager,
            [[$overnightStart->copy()->addHours(4), $overnightStart->copy()->addHours(5)]]);

        // Standby duties.
        StandbyDuty::query()->create([
            'user_id' => $users['doctor1@axcess.test']->id,
            'branch_id' => $main->id,
            'department_id' => $users['doctor1@axcess.test']->department_id,
            'duty_date' => $weekStart->toDateString(),
            'starts_at' => $at($weekStart, '08:00'),
            'ends_at' => $at($weekStart, '22:00'),
            'status' => 'scheduled',
        ]);

        StandbyDuty::query()->create([
            'user_id' => $users['nurse1@axcess.test']->id,
            'branch_id' => $main->id,
            'department_id' => $users['nurse1@axcess.test']->department_id,
            'duty_date' => $weekStart->copy()->addDay()->toDateString(),
            'starts_at' => $at($weekStart->copy()->addDay(), '08:00'),
            'ends_at' => $at($weekStart->copy()->addDay(), '22:00'),
            'status' => 'scheduled',
        ]);

        // Leave: one approved (next week) and one pending (next Friday).
        $nextMonday = $weekStart->copy()->addWeek();

        LeaveRequest::query()->create([
            'user_id' => $users['nurse5@axcess.test']->id,
            'leave_type' => 'annual',
            'starts_on' => $nextMonday->toDateString(),
            'ends_on' => $nextMonday->copy()->addDays(2)->toDateString(),
            'reason' => 'Family trip.',
            'status' => 'approved',
            'reviewed_by' => $mainManager->id,
            'reviewed_at' => now()->subDay(),
            'manager_notes' => 'Approved, cover arranged.',
        ]);

        LeaveRequest::query()->create([
            'user_id' => $users['reception@axcess.test']->id,
            'leave_type' => 'medical',
            'starts_on' => $nextMonday->copy()->addDays(4)->toDateString(),
            'ends_on' => $nextMonday->copy()->addDays(4)->toDateString(),
            'reason' => 'Medical appointment.',
            'status' => 'pending',
        ]);
    }
}
