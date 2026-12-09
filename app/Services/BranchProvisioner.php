<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Position;
use App\Models\ShiftTemplate;
use App\Models\StaffingRequirement;

class BranchProvisioner
{
    /**
     * Every new branch starts usable: one department, branch-wide clinical
     * requirements and the three standard shift templates.
     */
    public function provision(Branch $branch): void
    {
        $branch->departments()->firstOrCreate(
            ['name' => 'General Medicine'],
            ['code' => 'GEN'],
        );

        $requirements = [
            'doctor' => ['normal_min' => 1, 'break_min' => 1],
            'nurse' => ['normal_min' => 2, 'break_min' => 1],
        ];

        foreach ($requirements as $slug => $values) {
            $position = Position::query()->where('slug', $slug)->first();

            if ($position === null) {
                continue;
            }

            StaffingRequirement::query()->firstOrCreate(
                [
                    'branch_id' => $branch->id,
                    'department_id' => null,
                    'position_id' => $position->id,
                ],
                $values,
            );
        }

        $templates = [
            ['name' => 'Morning', 'start_time' => '08:00', 'end_time' => '18:00', 'crosses_midnight' => false],
            ['name' => 'Evening', 'start_time' => '12:00', 'end_time' => '22:00', 'crosses_midnight' => false],
            ['name' => 'Night', 'start_time' => '22:00', 'end_time' => '08:00', 'crosses_midnight' => true],
        ];

        foreach ($templates as $template) {
            ShiftTemplate::query()->firstOrCreate(
                ['branch_id' => $branch->id, 'name' => $template['name']],
                $template + ['break_minutes' => 60, 'is_active' => true],
            );
        }
    }
}
