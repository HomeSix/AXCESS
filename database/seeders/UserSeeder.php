<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $main = Branch::query()->where('code', 'MAIN')->firstOrFail();
        $north = Branch::query()->where('code', 'NORTH')->firstOrFail();

        $mainDepartments = Department::query()
            ->where('branch_id', $main->id)
            ->pluck('id', 'name');

        $northDepartment = Department::query()
            ->where('branch_id', $north->id)
            ->where('name', 'General Medicine')
            ->firstOrFail();

        $positions = Position::query()->pluck('id', 'slug');

        $users = [
            // Main clinic — admin and manager
            ['name' => 'Aisyah Rahman', 'email' => 'admin@axcess.test', 'role' => 'admin', 'branch_id' => null, 'department_id' => null, 'position_id' => $positions['administrator'], 'employee_no' => 'EMP-001'],
            ['name' => 'Daniel Lim', 'email' => 'manager@axcess.test', 'role' => 'manager', 'branch_id' => $main->id, 'department_id' => $mainDepartments['General Medicine'], 'position_id' => $positions['administrator'], 'employee_no' => 'EMP-002'],

            // Main clinic — doctors
            ['name' => 'Dr. Farid Ismail', 'email' => 'doctor1@axcess.test', 'role' => 'staff', 'branch_id' => $main->id, 'department_id' => $mainDepartments['General Medicine'], 'position_id' => $positions['doctor'], 'employee_no' => 'EMP-003'],
            ['name' => 'Dr. Mei Ling Tan', 'email' => 'doctor2@axcess.test', 'role' => 'staff', 'branch_id' => $main->id, 'department_id' => $mainDepartments['Emergency'], 'position_id' => $positions['doctor'], 'employee_no' => 'EMP-004'],
            ['name' => 'Dr. Haziq Zulkifli', 'email' => 'doctor3@axcess.test', 'role' => 'staff', 'branch_id' => $main->id, 'department_id' => $mainDepartments['Pediatrics'], 'position_id' => $positions['doctor'], 'employee_no' => 'EMP-005'],
            ['name' => 'Dr. Priya Nair', 'email' => 'doctor4@axcess.test', 'role' => 'staff', 'branch_id' => $main->id, 'department_id' => $mainDepartments['General Medicine'], 'position_id' => $positions['doctor'], 'employee_no' => 'EMP-006'],

            // Main clinic — nurses
            ['name' => 'Nurul Huda', 'email' => 'nurse1@axcess.test', 'role' => 'staff', 'branch_id' => $main->id, 'department_id' => $mainDepartments['General Medicine'], 'position_id' => $positions['nurse'], 'employee_no' => 'EMP-007'],
            ['name' => 'Siti Aminah', 'email' => 'nurse2@axcess.test', 'role' => 'staff', 'branch_id' => $main->id, 'department_id' => $mainDepartments['Emergency'], 'position_id' => $positions['nurse'], 'employee_no' => 'EMP-008'],
            ['name' => 'Kavitha Raj', 'email' => 'nurse3@axcess.test', 'role' => 'staff', 'branch_id' => $main->id, 'department_id' => $mainDepartments['Pediatrics'], 'position_id' => $positions['nurse'], 'employee_no' => 'EMP-009'],
            ['name' => 'Jessica Wong', 'email' => 'nurse4@axcess.test', 'role' => 'staff', 'branch_id' => $main->id, 'department_id' => $mainDepartments['General Medicine'], 'position_id' => $positions['nurse'], 'employee_no' => 'EMP-010'],
            ['name' => 'Amirah Salleh', 'email' => 'nurse5@axcess.test', 'role' => 'staff', 'branch_id' => $main->id, 'department_id' => $mainDepartments['General Medicine'], 'position_id' => $positions['nurse'], 'employee_no' => 'EMP-011'],

            // Main clinic — reception
            ['name' => 'Hannah Yusof', 'email' => 'reception@axcess.test', 'role' => 'staff', 'branch_id' => $main->id, 'department_id' => $mainDepartments['General Medicine'], 'position_id' => $positions['receptionist'], 'employee_no' => 'EMP-012'],

            // North clinic — manager
            ['name' => 'Farah Zainal', 'email' => 'north.manager@axcess.test', 'role' => 'manager', 'branch_id' => $north->id, 'department_id' => $northDepartment->id, 'position_id' => $positions['administrator'], 'employee_no' => 'EMP-013'],

            // North clinic — doctors
            ['name' => 'Dr. Imran Bakar', 'email' => 'north.doctor@axcess.test', 'role' => 'staff', 'branch_id' => $north->id, 'department_id' => $northDepartment->id, 'position_id' => $positions['doctor'], 'employee_no' => 'EMP-014'],
            ['name' => 'Dr. Sarah Lim', 'email' => 'north.doctor2@axcess.test', 'role' => 'staff', 'branch_id' => $north->id, 'department_id' => $northDepartment->id, 'position_id' => $positions['doctor'], 'employee_no' => 'EMP-015'],

            // North clinic — nurses
            ['name' => 'Melissa Foo', 'email' => 'north.nurse1@axcess.test', 'role' => 'staff', 'branch_id' => $north->id, 'department_id' => $northDepartment->id, 'position_id' => $positions['nurse'], 'employee_no' => 'EMP-016'],
            ['name' => 'Aina Roslan', 'email' => 'north.nurse2@axcess.test', 'role' => 'staff', 'branch_id' => $north->id, 'department_id' => $northDepartment->id, 'position_id' => $positions['nurse'], 'employee_no' => 'EMP-017'],
            ['name' => 'Divya Menon', 'email' => 'north.nurse3@axcess.test', 'role' => 'staff', 'branch_id' => $north->id, 'department_id' => $northDepartment->id, 'position_id' => $positions['nurse'], 'employee_no' => 'EMP-018'],
            ['name' => 'Grace Teo', 'email' => 'north.nurse4@axcess.test', 'role' => 'staff', 'branch_id' => $north->id, 'department_id' => $northDepartment->id, 'position_id' => $positions['nurse'], 'employee_no' => 'EMP-019'],

            // North clinic — reception
            ['name' => 'Zulaikha Omar', 'email' => 'north.reception@axcess.test', 'role' => 'staff', 'branch_id' => $north->id, 'department_id' => $northDepartment->id, 'position_id' => $positions['receptionist'], 'employee_no' => 'EMP-020'],
        ];

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                ['email' => $user['email']],
                $user + [
                    'password' => 'password',
                    'employment_type' => 'full_time',
                    'status' => 'active',
                ],
            );
        }
    }
}
