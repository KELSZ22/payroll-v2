<?php

namespace Database\Factories;

use App\Features\Analytics\Models\WorkforceScenario;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkforceScenario> */
class WorkforceScenarioFactory extends Factory
{
    protected $model = WorkforceScenario::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'payroll_run_id' => PayrollRunFactory::new(),
            'created_by' => UserFactory::new(),
            'name' => 'Staffing scenario',
            'version' => 'workforce-hourly-v1',
            'inputs' => ['headcount_delta' => 0, 'rate_change_percent' => 0, 'overtime_change_percent' => 0],
            'result' => ['currency' => 'USD', 'net_delta_minor' => 0],
        ];
    }
}
