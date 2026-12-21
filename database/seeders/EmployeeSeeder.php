<?php

namespace Database\Seeders;

use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Employees\Models\Employee;
use App\Shared\Enums\DepartmentAssignmentType;
use App\Shared\Enums\EmployeeStatus;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $employees = [
            ['employee_number' => 'EMP-1001', 'first_name' => 'Ava', 'last_name' => 'Reyes', 'email' => 'ava.reyes@example.com', 'department' => 'HR-OPS'],
            ['employee_number' => 'EMP-1002', 'first_name' => 'Noah', 'last_name' => 'Cruz', 'email' => 'noah.cruz@example.com', 'department' => 'FIN-PAY'],
            ['employee_number' => 'EMP-1003', 'first_name' => 'Mia', 'last_name' => 'Santos', 'email' => 'mia.santos@example.com', 'department' => 'IT-FE'],
            ['employee_number' => 'EMP-1004', 'first_name' => 'Luca', 'last_name' => 'Diaz', 'email' => 'luca.diaz@example.com', 'department' => 'IT-BE'],
            ['employee_number' => 'EMP-1005', 'first_name' => 'Elena', 'last_name' => 'Navarro', 'email' => 'elena.navarro@example.com', 'department' => 'SAL-ACC'],
        ];

        foreach ($employees as $record) {
            $employee = Employee::query()->updateOrCreate(
                ['employee_number' => $record['employee_number']],
                [
                    'first_name' => $record['first_name'],
                    'last_name' => $record['last_name'],
                    'email' => $record['email'],
                    'status' => EmployeeStatus::Active,
                    'hired_on' => now()->subYears(2)->toDateString(),
                    'archived_at' => null,
                ],
            );

            $department = Department::query()->where('code', $record['department'])->first();

            if ($department === null) {
                continue;
            }

            DepartmentAssignment::query()->updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'department_id' => $department->id,
                    'assignment_type' => DepartmentAssignmentType::Primary,
                    'ends_on' => null,
                ],
                [
                    'starts_on' => now()->subYear()->toDateString(),
                ],
            );
        }
    }
}
