<?php

namespace Database\Factories;

use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentManager;
use App\Models\User;
use App\Shared\Enums\DepartmentManagerRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DepartmentManager>
 */
class DepartmentManagerFactory extends Factory
{
    protected $model = DepartmentManager::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'user_id' => User::factory(),
            'role' => DepartmentManagerRole::Manager,
            'is_primary' => false,
            'starts_on' => now()->toDateString(),
            'ends_on' => null,
        ];
    }

    public function supervisor(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => DepartmentManagerRole::Supervisor,
        ]);
    }
}
