<?php

namespace Database\Seeders;

use App\Models\SchedulingRule;
use Illuminate\Database\Seeder;

class SchedulingRuleSeeder extends Seeder
{
    public function run(): void
    {
        SchedulingRule::query()->updateOrCreate(
            ['branch_id' => null],
            [
                'default_shift_minutes' => 600,
                'break_minutes' => 60,
                'min_shift_minutes' => 240,
                'max_shift_minutes' => 720,
                'max_weekly_minutes' => 3000,
                'min_rest_minutes' => 480,
            ],
        );
    }
}
