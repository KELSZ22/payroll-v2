<?php

namespace App\Features\Analytics\Services;

use App\Features\Analytics\Models\WorkforceScenario;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Payroll\Models\PayrollRun;
use App\Features\Payroll\Services\PayrollCalculator;
use App\Features\Payroll\Services\PayrollSnapshotReplay;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class WorkforceScenarioService
{
    public const VERSION = 'workforce-hourly-v1';

    public function __construct(private PayrollInsightService $insights, private PayrollSnapshotReplay $replay, private PayrollCalculator $calculator, private AuditLogger $audit) {}

    /** @param array<string, mixed> $data */
    public function create(User $actor, array $data): WorkforceScenario
    {
        return DB::transaction(function () use ($actor, $data): WorkforceScenario {
            $run = PayrollRun::query()->whereKey($data['payroll_run_id'])->lockForUpdate()->firstOrFail();
            $this->insights->authorize($actor, $run);
            abort_unless($actor->can('payroll.calculate'), 403);
            if ($run->status !== 'released') {
                throw ValidationException::withMessages(['payroll_run_id' => 'Select a released payroll run as the scenario baseline.']);
            }
            $entries = $run->entries()->orderBy('id')->get();
            $headcount = $entries->count();
            $projectedHeadcount = $headcount + $data['headcount_delta'];
            if ($headcount === 0 || $projectedHeadcount < 0 || $projectedHeadcount > 10000) {
                throw ValidationException::withMessages(['headcount_delta' => 'The projected headcount must be between 0 and 10000 and the baseline must have employees.']);
            }
            foreach (['gross_minor', 'deductions_minor', 'net_minor'] as $field) {
                if ($entries->sum($field) !== $run->{$field}) {
                    throw ValidationException::withMessages(['payroll_run_id' => 'The baseline totals do not match its employee snapshots.']);
                }
            }
            $totals = ['gross_minor' => 0, 'deductions_minor' => 0, 'net_minor' => 0];
            foreach ($entries as $entry) {
                $verification = $this->replay->replay($entry);
                if (! $verification['supported'] || ! $verification['matches'] || ($entry->snapshot['currency'] ?? null) !== $run->currency) {
                    throw ValidationException::withMessages(['payroll_run_id' => 'The baseline contains an unsupported or inconsistent calculation snapshot.']);
                }
                $inputs = $this->replay->inputs($entry->snapshot);
                foreach ($inputs['days'] as &$day) {
                    $day['hourly_rate_minor'] = intdiv($day['hourly_rate_minor'] * (100 + $data['rate_change_percent']) + 50, 100);
                    $day['overtime_minutes'] = intdiv($day['overtime_minutes'] * (100 + $data['overtime_change_percent']) + 50, 100);
                }
                unset($day);
                try {
                    $result = $this->calculator->calculate($inputs['days'], $inputs['adjustments']);
                } catch (InvalidArgumentException $exception) {
                    throw ValidationException::withMessages(['scenario' => $exception->getMessage()]);
                }
                foreach (array_keys($totals) as $field) {
                    $totals[$field] += $result[$field];
                }
            }
            $gross = intdiv($totals['gross_minor'] * $projectedHeadcount + intdiv($headcount, 2), $headcount);
            $deductions = intdiv($totals['deductions_minor'] * $projectedHeadcount + intdiv($headcount, 2), $headcount);
            if ($gross > 999999999999) {
                throw ValidationException::withMessages(['scenario' => 'Projected cost exceeds the supported payroll amount. Use a smaller scenario.']);
            }
            $scenario = WorkforceScenario::query()->create([
                'payroll_run_id' => $run->id, 'created_by' => $actor->id, 'name' => $data['name'], 'version' => self::VERSION,
                'inputs' => array_intersect_key($data, array_flip(['headcount_delta', 'rate_change_percent', 'overtime_change_percent'])),
                'result' => ['currency' => $run->currency, 'baseline_headcount' => $headcount, 'projected_headcount' => $projectedHeadcount,
                    'baseline' => $run->only(['gross_minor', 'deductions_minor', 'net_minor']),
                    'projected' => ['gross_minor' => $gross, 'deductions_minor' => $deductions, 'net_minor' => $gross - $deductions],
                    'net_delta_minor' => $gross - $deductions - $run->net_minor,
                    'assumptions' => ['Uses saved attendance and pay rates.', 'Fixed adjustments stay unchanged per baseline employee.',
                        'Headcount changes scale the average cost of the simulated employee mix; no individual is selected.', 'No future tax or statutory rules are inferred.']],
            ]);
            $this->audit->record('workforce.scenario_created', $scenario, [], ['baseline_run_id' => $run->id, 'version' => self::VERSION], $actor);

            return $scenario;
        });
    }
}
