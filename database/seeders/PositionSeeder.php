<?php

namespace Database\Seeders;

use App\Models\Position;
use Illuminate\Database\Seeder;

class PositionSeeder extends Seeder
{
    public function run(): void
    {
        $positions = [
            ['name' => 'Doctor', 'slug' => 'doctor', 'is_clinical' => true],
            ['name' => 'Nurse', 'slug' => 'nurse', 'is_clinical' => true],
            ['name' => 'Receptionist', 'slug' => 'receptionist', 'is_clinical' => false],
            ['name' => 'Administrator', 'slug' => 'administrator', 'is_clinical' => false],
        ];

        foreach ($positions as $position) {
            Position::query()->updateOrCreate(
                ['slug' => $position['slug']],
                $position,
            );
        }
    }
}
