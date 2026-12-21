<?php

namespace App\Features\Analytics\Services;

use App\Features\Payroll\Models\PayrollRun;
use App\Features\Payroll\Services\PayrollSnapshotReplay;

class PayrollAnomalyDetector
{
    public const VERSION = 'payroll-checks-v1';

    public function __construct(private PayrollSnapshotReplay $replay) {}

    /** @return array<string, int|string> */
    public function rules(): array
    {
        return ['overtime_share_percent' => 25, 'deduction_share_percent' => 50, 'net_change_percent' => 20,
            'minimum_net_change_minor' => 1000, 'prior_run_limit' => 12, 'baseline' => 'Previous released run in the same department, currency, and number of calendar days.'];
    }

    /** @return list<array{key: string, entry_id: int, employee_id: int, employee: array<string, mixed>, code: string, severity: string, message: string, baseline_run_id: int|null}> */
    public function detect(PayrollRun $run): array
    {
        $previous = PayrollRun::query()->where('department_id', $run->department_id)->where('currency', $run->currency)
            ->where('status', 'released')->whereDate('period_end', '<', $run->period_start->toDateString())
            ->orderByDesc('period_end')->orderByDesc('id')->limit(12)->with('entries')->get()
            ->first(fn (PayrollRun $candidate): bool => $candidate->period_start->diffInDays($candidate->period_end) === $run->period_start->diffInDays($run->period_end));
        $priorEntries = $previous?->entries->keyBy('employee_id') ?? collect();
        $findings = [];
        $seenAttendance = [];
        foreach ($run->entries()->orderBy('id')->get() as $entry) {
            $add = function (string $code, string $message, string $severity = 'warning', ?int $baselineRunId = null) use (&$findings, $entry): void {
                $findings[] = ['key' => $entry->id.':'.$code, 'entry_id' => $entry->id, 'employee_id' => $entry->employee_id,
                    'employee' => $entry->snapshot['employee'] ?? [], 'code' => $code, 'severity' => $severity, 'message' => $message, 'baseline_run_id' => $baselineRunId];
            };
            $replayed = $this->replay->replay($entry);
            if (! $replayed['supported']) {
                $add('unreplayable_snapshot', $replayed['error'], 'critical');
            } elseif (! $replayed['matches']) {
                $add('calculation_mismatch', 'Saved payroll totals do not match the saved calculation inputs.', 'critical');
            }
            if ($run->calculation_version !== ($entry->snapshot['version'] ?? null)) {
                $add('version_mismatch', 'The employee snapshot version differs from the payroll run version.', 'critical');
            }
            $regular = 0;
            $overtime = 0;
            if ($replayed['supported']) {
                foreach ($entry->snapshot['days'] as $day) {
                    $regular += $day['regular_minutes'];
                    $overtime += $day['overtime_minutes'];
                    $id = $day['attendance_id'] ?? null;
                    if (is_int($id)) {
                        if (isset($seenAttendance[$id])) {
                            $add('duplicate_attendance', 'An attendance reference appears more than once in this run.', 'critical');
                        }
                        $seenAttendance[$id] = true;
                    }
                }
            }
            if ($overtime > 0 && $overtime * 100 > ($regular + $overtime) * 25) {
                $add('high_overtime', 'Overtime is more than 25% of recorded paid minutes.');
            }
            if ($entry->gross_minor > 0 && $entry->deductions_minor * 100 > $entry->gross_minor * 50) {
                $add('high_deductions', 'Deductions are more than 50% of gross pay.');
            }
            if ($entry->gross_minor > 0 && $entry->net_minor === 0) {
                $add('zero_net_pay', 'Positive gross pay results in zero net pay.');
            }
            $prior = $priorEntries->get($entry->employee_id);
            if ($prior !== null && abs($entry->net_minor - $prior->net_minor) >= 1000
                && ($prior->net_minor === 0 || abs($entry->net_minor - $prior->net_minor) * 100 >= $prior->net_minor * 20)) {
                $add('net_pay_change', 'Net pay changed by at least 20% and 10 currency units against the previous comparable released run.', baselineRunId: $previous->id);
            }
        }
        $unique = [];
        foreach ($findings as $finding) {
            $unique[$finding['key']] = $finding;
        }

        return array_values($unique);
    }
}
