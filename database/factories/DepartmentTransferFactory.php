<?php

namespace Database\Factories;

use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentTransfer;
use App\Features\Employees\Models\Employee;
use App\Models\User;
use App\Shared\Enums\DepartmentAssignmentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DepartmentTransfer>
 */
class DepartmentTransferFactory extends Factory
{
    protected $model = DepartmentTransfer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'from_department_id' => Department::factory(),
            'to_department_id' => Department::factory(),
            'assignment_type' => DepartmentAssignmentType::Primary,
            'effective_on' => now()->toDateString(),
            'reason' => fake()->sentence(),
            'transferred_by' => User::factory(),
        ];
    }
}
