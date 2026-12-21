<?php

namespace Database\Factories;

use App\Features\Payroll\Models\PayrollEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayrollEntry> */
class PayrollEntryFactory extends Factory
{
    protected $model = PayrollEntry::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'payroll_run_id' => PayrollRunFactory::new(),
            'employee_id' => EmployeeFactory::new(),
            'snapshot' => ['version' => 'hourly-v1'],
            'gross_minor' => 80000,
            'deductions_minor' => 0,
            'net_minor' => 80000,
        ];
    }
}
