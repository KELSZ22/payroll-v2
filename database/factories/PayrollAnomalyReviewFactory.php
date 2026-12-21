<?php

namespace Database\Factories;

use App\Features\Analytics\Models\PayrollAnomalyReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayrollAnomalyReview> */
class PayrollAnomalyReviewFactory extends Factory
{
    protected $model = PayrollAnomalyReview::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'payroll_anomaly_scan_id' => PayrollAnomalyScanFactory::new(),
            'reviewed_by' => UserFactory::new(),
            'finding_key' => '1:high_overtime',
            'decision' => 'acknowledged',
            'note' => 'Approved overtime reviewed.',
        ];
    }
}
