<?php

namespace Database\Factories;

use App\Features\Payroll\Models\PayrollRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayrollRun> */
class PayrollRunFactory extends Factory
{
    protected $model = PayrollRun::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'department_id' => DepartmentFactory::new(),
            'period_start' => today()->startOfMonth()->toDateString(),
            'period_end' => today()->toDateString(),
            'currency' => 'USD',
            'status' => 'draft',
            'prepared_by' => UserFactory::new(),
        ];
    }
}
