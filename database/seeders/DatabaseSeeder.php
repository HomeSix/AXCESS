<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PositionSeeder::class,
            BranchSeeder::class,
            SchedulingRuleSeeder::class,
            StaffingRequirementSeeder::class,
            ShiftTemplateSeeder::class,
            UserSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
