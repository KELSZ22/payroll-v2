<?php

namespace Database\Factories;

use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Employees\Models\Employee;
use App\Shared\Enums\DepartmentAssignmentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DepartmentAssignment>
 */
class DepartmentAssignmentFactory extends Factory
{
    protected $model = DepartmentAssignment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'department_id' => Department::factory(),
            'assignment_type' => DepartmentAssignmentType::Primary,
            'starts_on' => now()->toDateString(),
            'ends_on' => null,
        ];
    }

    public function secondary(): static
    {
        return $this->state(fn (array $attributes): array => [
            'assignment_type' => DepartmentAssignmentType::Secondary,
        ]);
    }
}
