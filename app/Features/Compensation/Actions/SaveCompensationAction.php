<?php

namespace App\Features\Compensation\Actions;

use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Compensation\Models\CompensationRate;
use App\Features\Employees\Models\Employee;
use App\Features\Employees\Services\EmployeeQueryService;
use App\Models\User;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveCompensationAction
{
    public function __construct(private EmployeeQueryService $employees, private AuditLogger $audit) {}

    /** @param array<string, mixed> $data */
    public function handle(User $actor, array $data, ?CompensationRate $rate = null): CompensationRate
    {
        return DB::transaction(function () use ($actor, $data, $rate): CompensationRate {
            abort_unless($actor->can($rate === null ? 'compensation.create' : 'compensation.update'), 403);
            if ($rate !== null) {
                $rate = CompensationRate::query()->lockForUpdate()->findOrFail($rate->id);
                abort_unless($this->employees->canManage($actor, $rate->employee), 403);
                if ($rate->status !== 'pending') {
                    throw ValidationException::withMessages(['compensation' => 'Approved rates must be changed using a new effective date.']);
                }
            }
            $employee = Employee::query()->whereKey($data['employee_id'])->lockForUpdate()->firstOrFail();
            abort_unless($this->employees->canManage($actor, $employee), 403);
            if (CompensationRate::query()->where('employee_id', $employee->id)->whereDate('effective_on', $data['effective_on'])->when($rate !== null, fn ($query) => $query->whereKeyNot($rate->id))->exists()) {
                throw ValidationException::withMessages(['effective_on' => 'A pay rate already exists for this effective date.']);
            }
            $event = $rate === null ? 'compensation.created' : 'compensation.updated';
            $rate ??= new CompensationRate;
            $rate->fill([
                'employee_id' => $employee->id,
                'effective_on' => $data['effective_on'],
                'currency' => $data['currency'],
                'hourly_rate_minor' => Money::minor((string) $data['hourly_rate']),
                'overtime_multiplier_bps' => $data['overtime_multiplier_bps'],
                'reason' => $data['reason'],
                'created_by' => $actor->id,
                'status' => 'pending',
            ])->save();
            $this->audit->record($event, $rate, [], ['employee_id' => $employee->id, 'effective_on' => $data['effective_on']], $actor);

            return $rate;
        });
    }

    public function approve(User $actor, CompensationRate $rate): void
    {
        DB::transaction(function () use ($actor, $rate): void {
            $rate = CompensationRate::query()->lockForUpdate()->findOrFail($rate->id);
            abort_unless($actor->can('compensation.approve') && $this->employees->canManage($actor, $rate->employee), 403);
            if ($rate->created_by === $actor->id || $rate->employee->user_id === $actor->id) {
                throw ValidationException::withMessages(['compensation' => 'A pay rate requires an independent approver.']);
            }
            if ($rate->status === 'approved') {
                return;
            }
            $rate->fill(['status' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now()])->save();
            $this->audit->record('compensation.approved', $rate, [], ['status' => 'approved'], $actor);
        });
    }
}
