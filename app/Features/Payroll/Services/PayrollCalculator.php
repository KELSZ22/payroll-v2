<?php

namespace App\Features\Payroll\Services;

use InvalidArgumentException;

class PayrollCalculator
{
    public const VERSION = 'hourly-v1';

    /**
     * @param  list<array{regular_minutes: int, overtime_minutes: int, hourly_rate_minor: int, overtime_multiplier_bps: int}>  $days
     * @param  list<array{kind: string, amount_minor: int}>  $adjustments
     * @return array{regular_minor: int, overtime_minor: int, earnings_minor: int, gross_minor: int, deductions_minor: int, net_minor: int}
     */
    public function calculate(array $days, array $adjustments = []): array
    {
        $regular = 0;
        $overtime = 0;
        foreach ($days as $day) {
            if ($day['regular_minutes'] < 0 || $day['overtime_minutes'] < 0 || $day['regular_minutes'] + $day['overtime_minutes'] > 1440
                || $day['hourly_rate_minor'] < 1 || $day['hourly_rate_minor'] > 10000000
                || $day['overtime_multiplier_bps'] < 10000 || $day['overtime_multiplier_bps'] > 50000) {
                throw new InvalidArgumentException('Attendance or pay rate is outside the supported limits.');
            }
            $regular += intdiv($day['hourly_rate_minor'] * $day['regular_minutes'] + 30, 60);
            $overtime += intdiv($day['hourly_rate_minor'] * $day['overtime_minutes'] * $day['overtime_multiplier_bps'] + 300000, 600000);
        }
        $earnings = 0;
        $deductions = 0;
        foreach ($adjustments as $adjustment) {
            if (! in_array($adjustment['kind'], ['earning', 'deduction'], true) || $adjustment['amount_minor'] < 1 || $adjustment['amount_minor'] > 9999999999) {
                throw new InvalidArgumentException('Invalid payroll adjustment.');
            }
            if ($adjustment['kind'] === 'earning') {
                $earnings += $adjustment['amount_minor'];
            } else {
                $deductions += $adjustment['amount_minor'];
            }
        }
        $gross = $regular + $overtime + $earnings;
        if ($deductions > $gross) {
            throw new InvalidArgumentException('Deductions cannot exceed gross pay.');
        }

        return ['regular_minor' => $regular, 'overtime_minor' => $overtime, 'earnings_minor' => $earnings,
            'gross_minor' => $gross, 'deductions_minor' => $deductions, 'net_minor' => $gross - $deductions];
    }
}
