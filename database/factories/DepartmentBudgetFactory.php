<?php

namespace Database\Factories;

use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentBudget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DepartmentBudget>
 */
class DepartmentBudgetFactory extends Factory
{
    protected $model = DepartmentBudget::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'fiscal_year' => (int) now()->year,
            'amount' => fake()->randomFloat(2, 10000, 250000),
            'labor_cost_allocation' => fake()->randomFloat(2, 5000, 150000),
            'notes' => null,
        ];
    }
}
