<?php

namespace Database\Factories;

use App\Features\Analytics\Models\PayrollAnomalyScan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayrollAnomalyScan> */
class PayrollAnomalyScanFactory extends Factory
{
    protected $model = PayrollAnomalyScan::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'payroll_run_id' => PayrollRunFactory::new(),
            'created_by' => UserFactory::new(),
            'version' => 'payroll-checks-v1',
            'findings' => [],
            'rules' => [],
        ];
    }
}
