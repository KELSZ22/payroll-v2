<?php

namespace App\Features\Employees\Actions;

use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Employees\Models\Employee;
use App\Models\User;
use App\Shared\Enums\EmployeeStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ArchiveEmployeeAction
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(User $actor, Employee $employee, bool $restore = false): void
    {
        DB::transaction(function () use ($actor, $employee, $restore): void {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            Gate::forUser($actor)->authorize($restore ? 'restore' : 'archive', $employee);
            $before = ['status' => $employee->status->value];
            $employee->fill([
                'status' => $restore ? EmployeeStatus::Inactive : EmployeeStatus::Archived,
                'archived_at' => $restore ? null : now(),
            ])->save();
            $event = $restore ? 'restored' : 'archived';
            $employee->employmentHistory()->create([
                'actor_id' => $actor->id,
                'event' => $event,
                'effective_on' => today()->toDateString(),
                'profile' => ['status' => $employee->status->value],
            ]);
            $this->audit->record('employee.'.$event, $employee, $before, ['status' => $employee->status->value], $actor);
        });
    }
}
