<?php

namespace Database\Factories;

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccessScopeAssignment>
 */
class AccessScopeAssignmentFactory extends Factory
{
    protected $model = AccessScopeAssignment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'scope_type' => AccessScopeType::OwnRecords,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    public function ofType(AccessScopeType $type): static
    {
        return $this->state(fn (array $attributes): array => [
            'scope_type' => $type,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->subDay(),
        ]);
    }
}
