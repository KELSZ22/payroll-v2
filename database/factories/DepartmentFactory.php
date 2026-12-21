<?php

namespace Database\Factories;

use App\Features\Departments\Models\Department;
use App\Shared\Enums\DepartmentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'parent_id' => null,
            'name' => $name,
            'code' => Str::upper(Str::substr(Str::slug($name, ''), 0, 8)).fake()->unique()->numerify('##'),
            'description' => null,
            'status' => DepartmentStatus::Active,
            'requires_payroll_approval' => true,
            'depth' => 0,
            'path' => '',
            'sort_order' => 0,
            'archived_at' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Department $department): void {
            if ($department->path !== '') {
                return;
            }

            $department->forceFill([
                'path' => '/'.$department->id.'/',
                'depth' => 0,
            ])->save();
        });
    }

    public function childOf(Department $parent): static
    {
        return $this->afterCreating(function (Department $department) use ($parent): void {
            $department->forceFill([
                'parent_id' => $parent->id,
                'depth' => $parent->depth + 1,
                'path' => $parent->path.$department->id.'/',
            ])->save();
        });
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => DepartmentStatus::Archived,
            'archived_at' => now(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => DepartmentStatus::Inactive,
        ]);
    }
}
