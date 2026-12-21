<?php

namespace App\Features\Employees\Actions;

use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Features\Employees\Models\Employee;
use App\Features\Employees\Services\EmployeeQueryService;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SaveEmployeeAction
{
    public function __construct(
        private AuditLogger $audit,
        private EmployeeQueryService $employees,
    ) {}

    /** @param array<string, mixed> $data */
    public function handle(User $actor, array $data, ?Employee $employee = null): Employee
    {
        return DB::transaction(function () use ($actor, $data, $employee): Employee {
            $creating = $employee === null;
            if ($employee !== null) {
                $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            }
            Gate::forUser($actor)->authorize($creating ? 'create' : 'update', $employee ?? Employee::class);
            $profile = Arr::except($data, ['department_id', 'reason']);
            $before = $employee?->only(array_keys($profile)) ?? [];
            $employee ??= new Employee;
            $employee->fill($profile)->save();

            if ($creating) {
                $department = Department::query()->whereKey($data['department_id'])->firstOrFail();
                $ids = $this->employees->departmentIds($actor);
                abort_unless($ids === null || in_array($department->id, $ids, true), 403);
                if (! $department->isActive()) {
                    throw ValidationException::withMessages(['department_id' => 'Choose an active department.']);
                }
                $department->assignments()->create([
                    'employee_id' => $employee->id,
                    'assignment_type' => 'primary',
                    'starts_on' => $data['hired_on'],
                ]);
            }

            $event = $creating ? 'created' : 'updated';
            $employee->employmentHistory()->create([
                'actor_id' => $actor->id,
                'event' => $event,
                'effective_on' => $creating ? $data['hired_on'] : today()->toDateString(),
                'profile' => [...$employee->only(['employee_number', 'first_name', 'last_name', 'email', 'phone', 'job_title', 'employment_type', 'status', 'hired_on', 'ended_on']), 'reason' => $data['reason']],
            ]);
            $this->audit->record('employee.'.$event, $employee, $before, $employee->only(array_keys($profile)), $actor);

            return $employee;
        });
    }
}
