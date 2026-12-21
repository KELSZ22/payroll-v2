<?php

namespace App\Features\Analytics\Services;

use App\Features\Departments\Models\Department;
use App\Features\Employees\Services\EmployeeQueryService;
use App\Features\Payroll\Models\PayrollEntry;
use App\Features\Payroll\Models\PayrollRun;
use App\Features\Payroll\Services\PayrollSnapshotReplay;
use App\Models\User;
use App\Shared\Support\WorkforceScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class PayrollInsightService
{
    public function __construct(private WorkforceScope $scope, private PayrollSnapshotReplay $replay, private EmployeeQueryService $employees) {}

    public function authorize(User $actor, ?PayrollRun $run = null): void
    {
        abort_unless($actor->can('reports.view') && $actor->can('payroll.view'), 403);
        if ($run !== null) {
            abort_unless($actor->can('view', $run), 403);
        }
    }

    /** @return Builder<PayrollRun> */
    public function runs(User $actor): Builder
    {
        $this->authorize($actor);

        return $this->scope->departments(PayrollRun::query(), $actor);
    }

    /** @return Builder<Department> */
    public function departments(User $actor): Builder
    {
        $this->authorize($actor);
        $ids = $this->employees->departmentIds($actor);

        return Department::query()->when($ids !== null, fn (Builder $query) => $query->whereIn('id', $ids))->orderBy('name');
    }

    /** @return array<string, mixed> */
    public function dashboard(User $actor, string $from, string $to, ?int $departmentId = null): array
    {
        $query = $this->runs($actor)->where('status', 'released')->whereDate('period_end', '>=', $from)->whereDate('period_end', '<=', $to);
        if ($departmentId !== null) {
            abort_unless($this->scope->department($actor, $departmentId), 403);
            $query->where('department_id', $departmentId);
        }
        $runs = $query->with('department:id,name')->withCount('entries')->orderBy('period_end')->orderBy('id')->get();
        $departments = [];
        $trends = [];
        $currencies = [];
        foreach ($runs as $run) {
            $key = $run->department_id.':'.$run->currency;
            $departments[$key] ??= ['department_id' => $run->department_id, 'department' => $run->department->name,
                'currency' => $run->currency, 'gross_minor' => 0, 'deductions_minor' => 0, 'net_minor' => 0, 'runs' => 0, 'payslips' => 0];
            $month = $run->period_end->format('Y-m');
            $trendKey = $run->currency.':'.$month;
            $trends[$trendKey] ??= ['month' => $month, 'currency' => $run->currency, 'gross_minor' => 0, 'deductions_minor' => 0, 'net_minor' => 0];
            $currencies[$run->currency] ??= ['currency' => $run->currency, 'gross_minor' => 0, 'deductions_minor' => 0, 'net_minor' => 0];
            foreach (['gross_minor', 'deductions_minor', 'net_minor'] as $field) {
                $departments[$key][$field] += $run->{$field};
                $trends[$trendKey][$field] += $run->{$field};
                $currencies[$run->currency][$field] += $run->{$field};
            }
            $departments[$key]['runs']++;
            $departments[$key]['payslips'] += $run->entries_count;
        }

        return ['departments' => array_values($departments), 'trends' => array_values($trends), 'totals' => array_values($currencies), 'run_count' => $runs->count()];
    }

    /** @return list<array<string, mixed>> */
    public function workforce(User $actor, string $asOf): array
    {
        $this->authorize($actor);
        $employeeDates = function (Builder $query) use ($asOf): void {
            $query->where(fn (Builder $query) => $query->whereNull('hired_on')->orWhereDate('hired_on', '<=', $asOf))
                ->where(fn (Builder $query) => $query->whereNull('ended_on')->orWhereDate('ended_on', '>=', $asOf))
                ->where(fn (Builder $query) => $query->whereNull('archived_at')->orWhereDate('archived_at', '>', $asOf));
        };
        $assignmentDates = function (Builder $query) use ($asOf, $employeeDates): void {
            $query->whereDate('starts_on', '<=', $asOf)->where(fn (Builder $query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>', $asOf))
                ->whereHas('employee', $employeeDates);
        };

        return array_values($this->departments($actor)->withCount([
            'assignments as primary_count' => fn (Builder $query) => $query->where('assignment_type', 'primary')->where($assignmentDates),
            'assignments as secondary_count' => fn (Builder $query) => $query->where('assignment_type', 'secondary')->where($assignmentDates),
        ])->orderBy('name')->get()->map(fn (Department $department): array => [
            'id' => $department->id, 'name' => $department->name,
            'primary_count' => (int) $department->getAttribute('primary_count'),
            'secondary_count' => (int) $department->getAttribute('secondary_count'),
        ])->values()->all());
    }

    /** @return array<string, mixed> */
    public function timeMachine(User $actor, PayrollRun $run, ?PayrollRun $comparison = null): array
    {
        $this->authorize($actor, $run);
        if ($comparison !== null) {
            $this->authorize($actor, $comparison);
            if ($run->currency !== $comparison->currency) {
                throw ValidationException::withMessages(['compare_id' => 'Select a run in the same currency.']);
            }
        }
        $entries = $run->entries()->orderBy('employee_id')->get();
        $otherEntries = $comparison?->entries()->get()->keyBy('employee_id') ?? collect();
        $rows = [];
        foreach ($entries as $entry) {
            $other = $otherEntries->get($entry->employee_id);
            $rows[] = ['id' => $entry->id, 'employee_id' => $entry->employee_id, 'employee' => $entry->snapshot['employee'] ?? [],
                'snapshot' => $entry->snapshot, 'gross_minor' => $entry->gross_minor, 'deductions_minor' => $entry->deductions_minor, 'net_minor' => $entry->net_minor,
                'replay' => $this->replay->replay($entry),
                'comparison_net_minor' => $other?->net_minor, 'net_delta_minor' => $comparison === null ? null : $entry->net_minor - ($other->net_minor ?? 0)];
        }
        $removed = $otherEntries->whereNotIn('employee_id', $entries->pluck('employee_id'))->map(fn (PayrollEntry $entry): array => [
            'employee_id' => $entry->employee_id, 'employee' => $entry->snapshot['employee'] ?? [], 'net_minor' => $entry->net_minor,
        ])->values()->all();

        return ['entries' => $rows, 'comparison_only' => $removed, 'comparison' => $comparison?->only(['id', 'name', 'currency', 'status']),
            'net_delta_minor' => $comparison === null ? null : $run->net_minor - $comparison->net_minor];
    }
}
