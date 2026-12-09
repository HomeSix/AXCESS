<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\ShiftTemplate;
use Illuminate\Database\Seeder;

class ShiftTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            ['name' => 'Morning', 'start_time' => '08:00', 'end_time' => '18:00', 'crosses_midnight' => false],
            ['name' => 'Evening', 'start_time' => '12:00', 'end_time' => '22:00', 'crosses_midnight' => false],
            ['name' => 'Night', 'start_time' => '22:00', 'end_time' => '08:00', 'crosses_midnight' => true],
        ];

        foreach (Branch::query()->get() as $branch) {
            foreach ($templates as $template) {
                ShiftTemplate::query()->updateOrCreate(
                    ['branch_id' => $branch->id, 'name' => $template['name']],
                    $template + ['break_minutes' => 60, 'is_active' => true],
                );
            }
        }
    }
}
