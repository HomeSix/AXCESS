<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\SchedulingRule;
use App\Models\Shift;
use App\Models\ShiftBreak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelHelpersTest extends TestCase
{
    use RefreshDatabase;

    public function test_shift_duration_excludes_breaks(): void
    {
        $shift = new Shift([
            'starts_at' => '2026-01-05 08:00:00',
            'ends_at' => '2026-01-05 18:00:00',
        ]);

        $shift->setRelation('breaks', collect([
            new ShiftBreak([
                'starts_at' => '2026-01-05 12:00:00',
                'ends_at' => '2026-01-05 13:00:00',
            ]),
        ]));

        $this->assertSame(600, $shift->durationMinutes());
        $this->assertSame(60, $shift->breakMinutes());
        $this->assertSame(540, $shift->workedMinutes());
        $this->assertFalse($shift->isOvernight());
    }

    public function test_shift_detects_overnight(): void
    {
        $shift = new Shift([
            'starts_at' => '2026-01-05 22:00:00',
            'ends_at' => '2026-01-06 08:00:00',
        ]);

        $this->assertTrue($shift->isOvernight());
        $this->assertSame(600, $shift->durationMinutes());
    }

    public function test_leave_days_are_inclusive(): void
    {
        $leave = new LeaveRequest([
            'starts_on' => '2026-01-05',
            'ends_on' => '2026-01-07',
        ]);

        $this->assertSame(3, $leave->days());
    }

    public function test_user_role_helpers(): void
    {
        $manager = new User([
            'name' => 'Daniel Lim',
            'role' => 'manager',
            'branch_id' => 1,
        ]);

        $this->assertTrue($manager->isManager());
        $this->assertFalse($manager->isAdmin());
        $this->assertTrue($manager->canManage());
        $this->assertTrue($manager->managesBranch(1));
        $this->assertFalse($manager->managesBranch(2));
        $this->assertSame('DL', $manager->initials());

        $admin = new User(['name' => 'Aisyah Rahman', 'role' => 'admin']);
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->managesBranch(99));
    }

    public function test_scheduling_rule_falls_back_to_safe_defaults(): void
    {
        $rule = SchedulingRule::forBranch(123);

        $this->assertFalse($rule->exists);
        $this->assertSame(240, $rule->min_shift_minutes);
        $this->assertSame(720, $rule->max_shift_minutes);
        $this->assertSame(2700, $rule->max_weekly_minutes);
    }
}
