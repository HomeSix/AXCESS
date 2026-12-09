<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Position;
use App\Models\StaffingRequirement;
use Illuminate\Database\Seeder;

class StaffingRequirementSeeder extends Seeder
{
    public function run(): void
    {
        $doctor = Position::query()->where('slug', 'doctor')->firstOrFail();
        $nurse = Position::query()->where('slug', 'nurse')->firstOrFail();

        foreach (Branch::query()->get() as $branch) {
            StaffingRequirement::query()->updateOrCreate(
                [
                    'branch_id' => $branch->id,
                    'department_id' => null,
                    'position_id' => $doctor->id,
                ],
                ['normal_min' => 1, 'break_min' => 1],
            );

            StaffingRequirement::query()->updateOrCreate(
                [
                    'branch_id' => $branch->id,
                    'department_id' => null,
                    'position_id' => $nurse->id,
                ],
                ['normal_min' => 2, 'break_min' => 1],
            );
        }
    }
}
