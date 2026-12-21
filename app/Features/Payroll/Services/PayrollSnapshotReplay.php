<?php

namespace App\Features\Payroll\Services;

use App\Features\Payroll\Models\PayrollEntry;
use InvalidArgumentException;

class PayrollSnapshotReplay
{
    public function __construct(private PayrollCalculator $calculator) {}

    /** @param array<string, mixed> $snapshot
     * @return array{days: list<array{regular_minutes: int, overtime_minutes: int, hourly_rate_minor: int, overtime_multiplier_bps: int}>, adjustments: list<array{kind: string, amount_minor: int}>}
     */
    public function inputs(array $snapshot): array
    {
        if (($snapshot['version'] ?? null) !== PayrollCalculator::VERSION) {
            throw new InvalidArgumentException('This calculation version is not supported for replay.');
        }
        if (! isset($snapshot['days'], $snapshot['adjustments']) || ! is_array($snapshot['days']) || $snapshot['days'] === [] || ! is_array($snapshot['adjustments'])) {
            throw new InvalidArgumentException('The snapshot is missing calculation inputs.');
        }
        $days = [];
        foreach ($snapshot['days'] as $day) {
            if (! is_array($day)) {
                throw new InvalidArgumentException('The snapshot contains an invalid work day.');
            }
            foreach (['regular_minutes', 'overtime_minutes', 'hourly_rate_minor', 'overtime_multiplier_bps'] as $field) {
                if (! isset($day[$field]) || ! is_int($day[$field])) {
                    throw new InvalidArgumentException('The snapshot contains an invalid work day.');
                }
            }
            $days[] = ['regular_minutes' => $day['regular_minutes'], 'overtime_minutes' => $day['overtime_minutes'],
                'hourly_rate_minor' => $day['hourly_rate_minor'], 'overtime_multiplier_bps' => $day['overtime_multiplier_bps']];
        }
        $adjustments = [];
        foreach ($snapshot['adjustments'] as $line) {
            if (! is_array($line) || ! isset($line['kind'], $line['amount_minor']) || ! is_string($line['kind']) || ! is_int($line['amount_minor'])) {
                throw new InvalidArgumentException('The snapshot contains an invalid adjustment.');
            }
            $adjustments[] = ['kind' => $line['kind'], 'amount_minor' => $line['amount_minor']];
        }

        return compact('days', 'adjustments');
    }

    /** @return array<string, mixed> */
    public function replay(PayrollEntry $entry): array
    {
        try {
            $inputs = $this->inputs($entry->snapshot);
            $totals = $this->calculator->calculate($inputs['days'], $inputs['adjustments']);
            $matches = $totals['gross_minor'] === $entry->gross_minor && $totals['deductions_minor'] === $entry->deductions_minor && $totals['net_minor'] === $entry->net_minor;
            foreach ($totals as $field => $amount) {
                $matches = $matches && ($entry->snapshot['totals'][$field] ?? null) === $amount;
            }

            return ['supported' => true, 'matches' => $matches, 'totals' => $totals, 'error' => null];
        } catch (InvalidArgumentException $exception) {
            return ['supported' => false, 'matches' => false, 'totals' => null, 'error' => $exception->getMessage()];
        }
    }
}
