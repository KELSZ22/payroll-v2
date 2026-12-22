<?php

namespace App\Features\Dashboard\Services;

use App\Features\AccessControl\Services\AccessScopeService;
use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Models\ApprovalRequestStep;
use App\Features\Approvals\Services\ApprovalQueryService;
use App\Features\Attendance\Models\AttendanceEntry;
use App\Features\Departments\Models\Department;
use App\Features\Employees\Models\Employee;
use App\Features\Employees\Services\EmployeeQueryService;
use App\Features\Payroll\Models\PayrollEntry;
use App\Features\Payroll\Models\PayrollRun;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\ApprovalRequestStatus;
use App\Shared\Enums\EmployeeStatus;
use App\Shared\Support\WorkforceScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class DashboardService
{
    public function __construct(
        private WorkforceScope $scope,
        private EmployeeQueryService $employees,
        private AccessScopeService $access,
        private ApprovalQueryService $approvals,
    ) {}

    /** @return array<string, mixed> */
    public function overview(User $actor, string $month): array
    {
        $start = CarbonImmutable::parse($month.'-01')->startOfMonth();
        $end = $start->endOfMonth();
        $ids = $this->employees->departmentIds($actor);
        $personal = $this->access->scopeType($actor) === AccessScopeType::OwnRecords;
        $workforce = null;
        if ($actor->can('employees.view') || $actor->can('departments.view')) {
            $workforce = [
                'active_employees' => $actor->can('employees.view') ? $this->employees->visible($actor)->where('status', EmployeeStatus::Active)->count() : null,
                'active_departments' => $actor->can('departments.view') ? Department::query()->where('status', 'active')
                    ->when($ids !== null, fn (Builder $query) => $query->whereIn('id', $ids))->count() : null,
            ];
        }
        $attendance = null;
        if ($actor->can('attendance.view')) {
            $groups = $this->scope->departments(AttendanceEntry::query(), $actor, ownRecords: true)
                ->whereDate('work_date', '>=', $start->toDateString())->whereDate('work_date', '<=', $end->toDateString())
                ->select('status')->selectRaw('COUNT(*) as entry_count, SUM(regular_minutes) as regular_total, SUM(overtime_minutes) as overtime_total')
                ->groupBy('status')->get()->keyBy('status');
            $pending = $groups->get('pending');
            $approved = $groups->get('approved');
            $attendance = [
                'entries' => $groups->sum(fn (AttendanceEntry $row): int => (int) $row->getAttribute('entry_count')),
                'pending' => $pending === null ? 0 : (int) $pending->getAttribute('entry_count'),
                'approved' => $approved === null ? 0 : (int) $approved->getAttribute('entry_count'),
                'regular_minutes' => $approved === null ? 0 : (int) $approved->getAttribute('regular_total'),
                'overtime_minutes' => $approved === null ? 0 : (int) $approved->getAttribute('overtime_total'),
            ];
        }
        $requests = null;
        if ($actor->can('approvals.view') || $actor->can('approvals.create')) {
            $mine = ApprovalRequest::query()->where('requester_id', $actor->id);
            $requests = [
                'pending' => (clone $mine)->where('status', ApprovalRequestStatus::Pending)->count(),
                'recent' => $mine->with('department:id,name')->latest('id')->limit(4)->get()->map(fn (ApprovalRequest $request): array => $this->requestRow($request))->values()->all(),
            ];
        }

        return [
            'month' => $month,
            'month_label' => $start->format('F Y'),
            'scope_label' => $this->access->scopeType($actor)->label(),
            'personal' => $personal,
            'updated_at' => now()->toIso8601String(),
            'workforce' => $workforce,
            'attendance' => $attendance,
            'approvals' => $this->approvalQueue($actor, $ids),
            'requests' => $requests,
            'payroll' => $actor->can('payroll.view') ? $this->payroll($actor, $start, $end) : null,
            'payslips' => $this->payslips($actor, $start, $end),
            'actions' => [
                'create_employee' => $actor->can('employees.view') && $actor->can('create', Employee::class),
                'record_attendance' => $actor->can('attendance.view') && $actor->can('attendance.create'),
                'create_payroll' => $actor->can('payroll.view') && $actor->can('create', PayrollRun::class),
                'analytics' => $actor->can('payroll.view') && $actor->can('reports.view'),
            ],
        ];
    }

    /** @param list<int>|null $ids
     * @return array<string, mixed>|null
     */
    private function approvalQueue(User $actor, ?array $ids): ?array
    {
        if (! $actor->can('approvals.view') || (! $actor->can('approvals.approve') && ! $actor->can('approvals.reject'))) {
            return null;
        }
        $query = ApprovalRequest::query()->where('status', ApprovalRequestStatus::Pending)
            ->with(['department:id,name', 'steps.decisions']);
        if ($ids !== null) {
            $query->where(fn (Builder $query) => $query->whereNull('department_id')->orWhereIn('department_id', $ids));
        }
        $assigned = $query->orderBy('submitted_at')->orderBy('id')->get()->filter(function (ApprovalRequest $request) use ($actor): bool {
            $step = $request->currentStep();
            if (! $step instanceof ApprovalRequestStep || ! $this->approvals->userIsCurrentApprover($actor, $request)) {
                return false;
            }
            if ($step->required_permission !== null && ! $actor->can($step->required_permission)) {
                return false;
            }
            if (($step->prevent_self_approval || ($request->workflow_snapshot['prevent_self_approval'] ?? true)) && $request->requester_id === $actor->id) {
                return false;
            }

            return ! $step->decisions->contains('actor_id', $actor->id);
        })->values();

        return [
            'pending' => $assigned->count(),
            'overdue' => $assigned->filter(fn (ApprovalRequest $request): bool => $request->currentStep()?->due_at?->isPast() ?? false)->count(),
            'items' => $assigned->take(5)->map(fn (ApprovalRequest $request): array => [
                ...$this->requestRow($request),
                'step' => $request->currentStep()?->name,
                'due_at' => $request->currentStep()?->due_at?->toIso8601String(),
                'overdue' => $request->currentStep()?->due_at?->isPast() ?? false,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function payroll(User $actor, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $monthRuns = $this->scope->departments(PayrollRun::query(), $actor)
            ->whereDate('period_end', '>=', $start->toDateString())->whereDate('period_end', '<=', $end->toDateString());
        $statuses = (clone $monthRuns)->select('status')->selectRaw('COUNT(*) as run_count')->groupBy('status')->get()
            ->mapWithKeys(fn (PayrollRun $run): array => [$run->status => (int) $run->getAttribute('run_count')])->all();
        $released = $this->scope->departments(PayrollRun::query(), $actor)->where('status', 'released')
            ->whereDate('period_end', '>=', $start->subMonths(5)->toDateString())->whereDate('period_end', '<=', $end->toDateString())
            ->orderBy('currency')->orderBy('period_end')->orderBy('id')->get(['currency', 'period_end', 'gross_minor', 'deductions_minor', 'net_minor']);
        $series = [];
        foreach ($released->groupBy('currency') as $currency => $runs) {
            $months = [];
            for ($offset = 5; $offset >= 0; $offset--) {
                $month = $start->subMonths($offset);
                $matching = $runs->filter(fn (PayrollRun $run): bool => $run->period_end->format('Y-m') === $month->format('Y-m'));
                $months[] = ['month' => $month->format('Y-m'), 'label' => $month->format('M'),
                    'gross_minor' => $matching->sum('gross_minor'), 'deductions_minor' => $matching->sum('deductions_minor'),
                    'net_minor' => $matching->sum('net_minor'), 'runs' => $matching->count()];
            }
            $series[] = ['currency' => $currency, 'months' => $months];
        }

        return [
            'open' => array_sum(array_intersect_key($statuses, array_flip(['draft', 'calculated', 'pending', 'finalized']))),
            'released' => $statuses['released'] ?? 0,
            'statuses' => $statuses,
            'series' => $series,
            'recent' => $monthRuns->with('department:id,name')->latest('id')->limit(6)->get()->map(fn (PayrollRun $run): array => [
                'id' => $run->id, 'name' => $run->name, 'department' => $run->department->name, 'status' => $run->status,
                'currency' => $run->currency, 'net_minor' => $run->calculated_at === null ? null : $run->net_minor,
                'period_start' => $run->period_start->toDateString(), 'period_end' => $run->period_end->toDateString(),
            ])->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function payslips(User $actor, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $query = PayrollEntry::query()->whereHas('employee', fn (Builder $query) => $query->where('user_id', $actor->id))
            ->whereHas('run', fn (Builder $query) => $query->where('status', 'released')->whereDate('period_end', '>=', $start->toDateString())->whereDate('period_end', '<=', $end->toDateString()));

        return ['count' => (clone $query)->count(), 'recent' => $query->with('run:id,name,currency,period_start,period_end')->latest('id')->limit(3)->get()->map(fn (PayrollEntry $entry): array => [
            'id' => $entry->id, 'name' => $entry->run->name, 'currency' => $entry->run->currency, 'net_minor' => $entry->net_minor,
            'period_start' => $entry->run->period_start->toDateString(), 'period_end' => $entry->run->period_end->toDateString(),
        ])->values()->all()];
    }

    /** @return array<string, mixed> */
    private function requestRow(ApprovalRequest $request): array
    {
        return ['id' => $request->id, 'title' => $request->title, 'type' => $request->request_type->label(),
            'status' => $request->status->value, 'department' => $request->department?->name,
            'submitted_at' => $request->submitted_at?->toIso8601String()];
    }
}
