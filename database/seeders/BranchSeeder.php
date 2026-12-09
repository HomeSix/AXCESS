<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $main = Branch::query()->updateOrCreate(
            ['code' => 'MAIN'],
            [
                'name' => 'Main Clinic',
                'address' => '12 Jalan Utama, 84000 Muar, Johor',
                'phone' => '06-1234 5678',
                'timezone' => 'Asia/Kuala_Lumpur',
                'opens_at' => '08:00',
                'closes_at' => '22:00',
                'is_24_hours' => false,
                'is_active' => true,
            ],
        );

        foreach ([
            ['name' => 'General Medicine', 'code' => 'GEN'],
            ['name' => 'Emergency', 'code' => 'EMR'],
            ['name' => 'Pediatrics', 'code' => 'PED'],
        ] as $department) {
            $main->departments()->updateOrCreate(
                ['name' => $department['name']],
                $department,
            );
        }

        $north = Branch::query()->updateOrCreate(
            ['code' => 'NORTH'],
            [
                'name' => 'North Clinic',
                'address' => '88 Jalan Utara, 84000 Muar, Johor',
                'phone' => '06-8765 4321',
                'timezone' => 'Asia/Kuala_Lumpur',
                'opens_at' => '09:00',
                'closes_at' => '19:00',
                'is_24_hours' => false,
                'is_active' => true,
            ],
        );

        $north->departments()->updateOrCreate(
            ['name' => 'General Medicine'],
            ['name' => 'General Medicine', 'code' => 'GEN'],
        );
    }
}
