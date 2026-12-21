<?php

namespace App\Features\Attendance\Actions;

use App\Features\Attendance\Models\AttendanceEntry;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Employees\Models\Employee;
use App\Models\User;
use App\Shared\Support\WorkforceScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveAttendanceAction
{
    public function __construct(private WorkforceScope $scope, private AuditLogger $audit) {}

    /** @param array<string, mixed> $data */
    public function handle(User $actor, array $data, ?AttendanceEntry $entry = null): AttendanceEntry
    {
        return DB::transaction(function () use ($actor, $data, $entry): AttendanceEntry {
            abort_unless($actor->can($entry === null ? 'attendance.create' : 'attendance.update'), 403);
            if ($entry !== null) {
                $entry = AttendanceEntry::query()->lockForUpdate()->findOrFail($entry->id);
                abort_unless($this->scope->attendance($actor, $entry->department_id, $entry->employee), 403);
                $this->ensureUnclaimed($entry);
            }
            $employee = Employee::query()->whereKey($data['employee_id'])->lockForUpdate()->firstOrFail();
            abort_unless($this->scope->attendance($actor, (int) $data['department_id'], $employee), 403);
            $assigned = $employee->assignments()->where('department_id', $data['department_id'])->whereDate('starts_on', '<=', $data['work_date'])
                ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>', $data['work_date']))->whereHas('department', fn ($query) => $query->where('status', 'active'))->exists();
            if (! $assigned || ($employee->hired_on !== null && $data['work_date'] < $employee->hired_on->toDateString())
                || ($employee->ended_on !== null && $data['work_date'] > $employee->ended_on->toDateString())) {
                throw ValidationException::withMessages(['employee_id' => 'The employee must be employed and assigned to this department on the work date.']);
            }
            if ($data['regular_minutes'] + $data['overtime_minutes'] < 1 || $data['regular_minutes'] + $data['overtime_minutes'] > 1440) {
                throw ValidationException::withMessages(['regular_minutes' => 'Total time must be between 1 and 1440 minutes per day.']);
            }
            if (AttendanceEntry::query()->where('employee_id', $employee->id)->whereDate('work_date', $data['work_date'])->when($entry !== null, fn ($query) => $query->whereKeyNot($entry->id))->exists()) {
                throw ValidationException::withMessages(['work_date' => 'This employee already has an attendance entry for this date.']);
            }
            $before = $entry?->toArray() ?? [];
            $entry ??= new AttendanceEntry;
            $entry->fill([...$data, 'status' => 'pending', 'recorded_by' => $actor->id, 'approved_by' => null, 'approved_at' => null])->save();
            $this->audit->record('attendance.saved', $entry, $before, $entry->only(['work_date', 'regular_minutes', 'overtime_minutes', 'status']), $actor);

            return $entry;
        });
    }

    public function approve(User $actor, AttendanceEntry $entry): void
    {
        DB::transaction(function () use ($actor, $entry): void {
            $entry = AttendanceEntry::query()->lockForUpdate()->findOrFail($entry->id);
            abort_unless($actor->can('attendance.approve') && $this->scope->department($actor, $entry->department_id), 403);
            if ($entry->recorded_by === $actor->id || $entry->employee->user_id === $actor->id) {
                throw ValidationException::withMessages(['attendance' => 'Attendance requires an independent approver.']);
            }
            if ($entry->status === 'approved') {
                return;
            }
            $this->ensureUnclaimed($entry);
            $entry->fill(['status' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now()])->save();
            $this->audit->record('attendance.approved', $entry, [], ['status' => 'approved'], $actor);
        });
    }

    private function ensureUnclaimed(AttendanceEntry $entry): void
    {
        if (DB::table('payroll_entry_attendance')->where('attendance_entry_id', $entry->id)->exists()) {
            throw ValidationException::withMessages(['attendance' => 'Calculated payroll has locked this attendance entry.']);
        }
    }
}
