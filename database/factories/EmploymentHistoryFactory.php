<?php

namespace Database\Factories;

use App\Features\Employees\Models\Employee;
use App\Features\Employees\Models\EmploymentHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EmploymentHistory> */
class EmploymentHistoryFactory extends Factory
{
    protected $model = EmploymentHistory::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'event' => 'created',
            'effective_on' => now()->toDateString(),
            'profile' => ['job_title' => fake()->jobTitle()],
        ];
    }
}
