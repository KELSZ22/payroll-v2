<?php

namespace App\Features\Payroll\Actions;

use App\Features\Approvals\Models\ApprovalDecision;
use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Services\ApprovalEngine;
use App\Features\Attendance\Models\AttendanceEntry;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Compensation\Models\CompensationRate;
use App\Features\Departments\Models\Department;
use App\Features\Payroll\Models\PayrollAdjustment;
use App\Features\Payroll\Models\PayrollRun;
use App\Features\Payroll\Services\PayrollCalculator;
use App\Models\User;
use App\Shared\Enums\ApprovalRequestStatus;
use App\Shared\Enums\ApprovalRequestType;
use App\Shared\Support\Money;
use App\Shared\Support\WorkforceScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ProcessPayrollRunAction
{
    public function __construct(private WorkforceScope $scope, private PayrollCalculator $calculator, private ApprovalEngine $approvals, private AuditLogger $audit) {}

    /** @param array<string, mixed> $data */
    public function create(User $actor, array $data): PayrollRun
    {
        Gate::forUser($actor)->authorize('create', PayrollRun::class);
        abort_unless($this->scope->department($actor, (int) $data['department_id']), 403);
        $department = Department::query()->whereKey($data['department_id'])->firstOrFail();
        if (! $department->isActive()) {
            throw ValidationException::withMessages(['department_id' => 'Choose an active department.']);
        }
        if (Carbon::parse($data['period_start'])->diffInDays($data['period_end']) > 365) {
            throw ValidationException::withMessages(['period_end' => 'A pay period cannot exceed 366 days.']);
        }

        return DB::transaction(function () use ($actor, $data): PayrollRun {
            $run = PayrollRun::query()->create([...$data, 'prepared_by' => $actor->id, 'status' => 'draft']);
            $this->audit->record('payroll.created', $run, [], $run->only(['department_id', 'period_start', 'period_end']), $actor);

            return $run;
        });
    }

    /** @param array<string, mixed> $data */
    public function adjustment(User $actor, PayrollRun $run, array $data): void
    {
        DB::transaction(function () use ($actor, $run, $data): void {
            $run = $this->lock($actor, $run, 'calculate');
            $this->requireStatus($run, ['draft']);
            $assigned = AttendanceEntry::query()->where('employee_id', $data['employee_id'])->where('department_id', $run->department_id)
                ->whereDate('work_date', '>=', $run->period_start->toDateString())->whereDate('work_date', '<=', $run->period_end->toDateString())->exists();
            if (! $assigned) {
                throw ValidationException::withMessages(['employee_id' => 'Select an employee with attendance in this department and pay period.']);
            }
            $existing = $run->adjustments()->where('employee_id', $data['employee_id'])->where('code', $data['code'])->exists();
            if ($existing) {
                throw ValidationException::withMessages(['code' => 'This adjustment code already exists for the employee.']);
            }
            $adjustment = $run->adjustments()->create([
                'employee_id' => $data['employee_id'], 'kind' => $data['kind'], 'code' => $data['code'],
                'description' => $data['description'], 'amount_minor' => Money::minor((string) $data['amount']), 'created_by' => $actor->id,
            ]);
            $this->audit->record('payroll.adjustment_added', $adjustment, [], $adjustment->only(['employee_id', 'kind', 'code']), $actor);
        });
    }

    public function removeAdjustment(User $actor, PayrollRun $run, PayrollAdjustment $adjustment): void
    {
        DB::transaction(function () use ($actor, $run, $adjustment): void {
            $run = $this->lock($actor, $run, 'calculate');
            $this->requireStatus($run, ['draft']);
            abort_unless($adjustment->payroll_run_id === $run->id, 404);
            $this->audit->record('payroll.adjustment_removed', $adjustment, $adjustment->only(['employee_id', 'kind', 'code']), [], $actor);
            $adjustment->delete();
        });
    }

    public function calculate(User $actor, PayrollRun $run): void
    {
        DB::transaction(function () use ($actor, $run): void {
            $run = $this->lock($actor, $run, 'calculate');
            if ($run->status === 'calculated') {
                return;
            }
            $this->requireStatus($run, ['draft']);
            Department::query()->whereKey($run->department_id)->lockForUpdate()->firstOrFail();
            $attendance = AttendanceEntry::query()->with('employee')->where('department_id', $run->department_id)
                ->whereDate('work_date', '>=', $run->period_start->toDateString())->whereDate('work_date', '<=', $run->period_end->toDateString())
                ->whereNotIn('id', DB::table('payroll_entry_attendance')->select('attendance_entry_id'))
                ->orderBy('id')->lockForUpdate()->get();
            if ($attendance->isEmpty() || $attendance->contains(fn (AttendanceEntry $entry): bool => $entry->status !== 'approved')) {
                throw ValidationException::withMessages(['payroll' => 'The pay period must contain unprocessed attendance, with every entry approved.']);
            }
            $adjustments = $run->adjustments()->orderBy('id')->get();
            if ($adjustments->whereNotIn('employee_id', $attendance->pluck('employee_id'))->isNotEmpty()) {
                throw ValidationException::withMessages(['payroll' => 'Every adjusted employee must have unprocessed attendance in this run.']);
            }
            $rates = CompensationRate::query()->whereIn('employee_id', $attendance->pluck('employee_id'))->where('status', 'approved')
                ->whereDate('effective_on', '<=', $run->period_end)->orderByDesc('effective_on')->orderByDesc('id')->get()->groupBy('employee_id');
            $gross = 0;
            $deductions = 0;
            foreach ($attendance->groupBy('employee_id') as $employeeDays) {
                $employee = $employeeDays->first()->employee;
                $days = [];
                foreach ($employeeDays as $day) {
                    $rate = $rates->get($employee->id, collect())->first(fn (CompensationRate $rate): bool => $rate->effective_on->toDateString() <= $day->work_date->toDateString());
                    if ($rate === null || $rate->currency !== $run->currency) {
                        throw ValidationException::withMessages(['payroll' => 'Every work date needs an approved pay rate in the run currency. Missing rate for '.$employee->employee_number.'.']);
                    }
                    $days[] = [
                        'attendance_id' => $day->id, 'work_date' => $day->work_date->toDateString(), 'compensation_rate_id' => $rate->id,
                        'regular_minutes' => $day->regular_minutes, 'overtime_minutes' => $day->overtime_minutes,
                        'hourly_rate_minor' => $rate->hourly_rate_minor, 'overtime_multiplier_bps' => $rate->overtime_multiplier_bps,
                    ];
                }
                $lines = array_values($adjustments->where('employee_id', $employee->id)->map(fn (PayrollAdjustment $line): array => $line->only(['kind', 'code', 'description', 'amount_minor']))->values()->all());
                try {
                    $totals = $this->calculator->calculate($days, $lines);
                } catch (InvalidArgumentException $exception) {
                    throw ValidationException::withMessages(['payroll' => $employee->employee_number.': '.$exception->getMessage()]);
                }
                $entry = $run->entries()->create([
                    'employee_id' => $employee->id,
                    'snapshot' => [
                        'version' => PayrollCalculator::VERSION,
                        'currency' => $run->currency,
                        'employee' => $employee->only(['id', 'employee_number', 'first_name', 'last_name']),
                        'department' => $run->department->only(['id', 'name', 'code']),
                        'period_start' => $run->period_start->toDateString(), 'period_end' => $run->period_end->toDateString(),
                        'days' => $days, 'adjustments' => $lines, 'totals' => $totals,
                        'rules' => ['pay_basis' => 'hourly', 'rounding' => 'half_up_per_day_per_component', 'minor_units_per_major' => 100, 'statutory_deductions' => 'entered_explicitly'],
                    ],
                    ...array_intersect_key($totals, array_flip(['gross_minor', 'deductions_minor', 'net_minor'])),
                ]);
                $entry->attendance()->attach($employeeDays->modelKeys());
                $gross += $totals['gross_minor'];
                $deductions += $totals['deductions_minor'];
            }
            if ($gross > 999999999999) {
                throw ValidationException::withMessages(['payroll' => 'The run exceeds the supported approval amount. Split the pay period.']);
            }
            $run->fill(['status' => 'calculated', 'calculation_version' => PayrollCalculator::VERSION,
                'calculated_by' => $actor->id, 'gross_minor' => $gross, 'deductions_minor' => $deductions, 'net_minor' => $gross - $deductions, 'calculated_at' => now()])->save();
            $this->audit->record('payroll.calculated', $run, [], ['version' => PayrollCalculator::VERSION, 'employee_count' => $run->entries()->count()], $actor);
        });
    }

    public function submit(User $actor, PayrollRun $run): void
    {
        DB::transaction(function () use ($actor, $run): void {
            $run = $this->lock($actor, $run, 'submit');
            if ($run->status === 'pending' && $run->approvalRequest?->status !== ApprovalRequestStatus::Rejected) {
                return;
            }
            $this->requireStatus($run, ['calculated', 'pending']);
            $request = $this->approvals->submit($actor, [
                'request_type' => ApprovalRequestType::PayrollRun->value,
                'title' => $run->name,
                'department_id' => $run->department_id,
                'amount' => Money::decimal($run->gross_minor),
                'summary' => 'Payroll '.$run->period_start->toDateString().' through '.$run->period_end->toDateString().' ('.$run->currency.').',
                'payload' => ['payroll_run_id' => $run->id, 'calculation_version' => $run->calculation_version],
                'resubmitted_from_id' => $run->approval_request_id,
            ]);
            $run->fill(['status' => 'pending', 'approval_request_id' => $request->id, 'submitted_by' => $actor->id])->save();
            if (! $request->steps()->where('status', '!=', 'skipped')->exists()) {
                throw ValidationException::withMessages(['payroll' => 'Payroll requires at least one applicable approval step.']);
            }
            $this->audit->record('payroll.submitted', $run, [], ['approval_request_id' => $request->id], $actor);
        });
    }

    public function finalize(User $actor, PayrollRun $run): void
    {
        DB::transaction(function () use ($actor, $run): void {
            $run = $this->lock($actor, $run, 'finalize');
            if (in_array($run->status, ['finalized', 'released'], true)) {
                return;
            }
            $this->requireStatus($run, ['pending']);
            $this->requireApproved($run);
            $run->fill(['status' => 'finalized', 'finalized_at' => now(), 'finalized_by' => $actor->id])->save();
            $this->audit->record('payroll.finalized', $run, [], ['status' => 'finalized'], $actor);
        });
    }

    public function release(User $actor, PayrollRun $run): void
    {
        DB::transaction(function () use ($actor, $run): void {
            $run = $this->lock($actor, $run, 'release');
            if ($run->status === 'released') {
                return;
            }
            $this->requireStatus($run, ['finalized']);
            $request = $this->requireApproved($run);
            $attempts = $run->approvalAttempts();
            $priorApproval = ApprovalDecision::query()->whereIn('approval_request_id', $attempts->pluck('id'))->where(function (Builder $query) use ($actor): void {
                $query->where('actor_id', $actor->id)->orWhere('on_behalf_of_id', $actor->id);
            })->whereHas('step', fn (Builder $query) => $query->whereNull('required_permission')->orWhere('required_permission', '!=', 'payroll.release'))->exists();
            if (in_array($actor->id, [$run->prepared_by, $run->calculated_by, $run->submitted_by], true) || $attempts->contains('requester_id', $actor->id) || $priorApproval || $run->adjustments()->where('created_by', $actor->id)->exists()) {
                throw ValidationException::withMessages(['payroll' => 'Release requires a person who neither prepared, submitted, nor approved this run.']);
            }
            $run->fill(['status' => 'released', 'released_at' => now(), 'released_by' => $actor->id])->save();
            $this->audit->record('payroll.released', $run, [], ['status' => 'released'], $actor);
        });
    }

    public function cancel(User $actor, PayrollRun $run): void
    {
        DB::transaction(function () use ($actor, $run): void {
            $run = $this->lock($actor, $run, 'cancel');
            if ($run->status === 'cancelled') {
                return;
            }
            $this->requireStatus($run, ['draft', 'calculated', 'pending']);
            if ($run->approval_request_id !== null) {
                $request = ApprovalRequest::query()->lockForUpdate()->findOrFail($run->approval_request_id);
                if ($request->status === ApprovalRequestStatus::Pending) {
                    $request->fill(['status' => ApprovalRequestStatus::Cancelled, 'completed_at' => now()])->save();
                }
            }
            Department::query()->whereKey($run->department_id)->lockForUpdate()->firstOrFail();
            DB::table('payroll_entry_attendance')->whereIn('payroll_entry_id', $run->entries()->select('id'))->delete();
            $run->fill(['status' => 'cancelled'])->save();
            $this->audit->record('payroll.cancelled', $run, [], ['status' => 'cancelled'], $actor);
        });
    }

    private function lock(User $actor, PayrollRun $run, string $ability): PayrollRun
    {
        $run = PayrollRun::query()->lockForUpdate()->findOrFail($run->id);
        Gate::forUser($actor)->authorize($ability, $run);

        return $run;
    }

    /** @param list<string> $allowed */
    private function requireStatus(PayrollRun $run, array $allowed): void
    {
        if (! in_array($run->status, $allowed, true)) {
            throw ValidationException::withMessages(['payroll' => 'This action is unavailable while the run is '.$run->status.'.']);
        }
    }

    private function requireApproved(PayrollRun $run): ApprovalRequest
    {
        $request = $run->approvalRequest;
        if ($request === null || $request->status !== ApprovalRequestStatus::Approved) {
            throw ValidationException::withMessages(['payroll' => 'The linked approval workflow must be completed first.']);
        }

        return $request;
    }
}
