<?php

namespace Database\Seeders;

use App\Models\Position;
use Illuminate\Database\Seeder;

class PositionSeeder extends Seeder
{
    public function run(): void
    {
        $positions = [
            ['name' => 'Doctor', 'slug' => 'doctor', 'is_clinical' => true, 'leave_days' => 14],
            ['name' => 'Nurse', 'slug' => 'nurse', 'is_clinical' => true, 'leave_days' => 14],
            ['name' => 'Receptionist', 'slug' => 'receptionist', 'is_clinical' => false, 'leave_days' => 12],
            ['name' => 'Administrator', 'slug' => 'administrator', 'is_clinical' => false, 'leave_days' => 14],
        ];

        foreach ($positions as $position) {
            Position::query()->updateOrCreate(
                ['slug' => $position['slug']],
                $position,
            );
        }
    }
}
