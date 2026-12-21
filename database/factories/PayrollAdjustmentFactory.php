<?php

namespace Database\Factories;

use App\Features\Payroll\Models\PayrollAdjustment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayrollAdjustment> */
class PayrollAdjustmentFactory extends Factory
{
    protected $model = PayrollAdjustment::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'payroll_run_id' => PayrollRunFactory::new(),
            'employee_id' => EmployeeFactory::new(),
            'kind' => 'deduction',
            'code' => fake()->unique()->bothify('ADJ-####'),
            'description' => 'Authorized deduction',
            'amount_minor' => 1000,
            'created_by' => UserFactory::new(),
        ];
    }
}
