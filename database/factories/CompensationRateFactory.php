<?php

namespace Database\Factories;

use App\Features\Compensation\Models\CompensationRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CompensationRate> */
class CompensationRateFactory extends Factory
{
    protected $model = CompensationRate::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'employee_id' => EmployeeFactory::new(),
            'effective_on' => today()->subYear()->toDateString(),
            'currency' => 'USD',
            'hourly_rate_minor' => 10000,
            'overtime_multiplier_bps' => 12500,
            'status' => 'pending',
            'created_by' => UserFactory::new(),
            'reason' => 'Initial hourly rate',
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => ['status' => 'approved', 'approved_by' => UserFactory::new(), 'approved_at' => now()]);
    }
}
