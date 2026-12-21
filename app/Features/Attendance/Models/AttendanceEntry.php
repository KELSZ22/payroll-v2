<?php

namespace App\Features\Attendance\Models;

use App\Features\Departments\Models\Department;
use App\Features\Employees\Models\Employee;
use App\Features\Payroll\Models\PayrollEntry;
use Database\Factories\AttendanceEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property bool $payroll_entries_exists
 * @property int $id
 * @property int $employee_id
 * @property int $department_id
 * @property Carbon $work_date
 * @property int $regular_minutes
 * @property int $overtime_minutes
 * @property string $status
 * @property int $recorded_by
 * @property int|null $approved_by
 * @property string|null $notes
 * @property-read Employee $employee
 * @property-read Department $department
 */
#[Fillable(['employee_id', 'department_id', 'work_date', 'regular_minutes', 'overtime_minutes', 'status', 'recorded_by', 'approved_by', 'notes', 'approved_at'])]
class AttendanceEntry extends Model
{
    /** @use HasFactory<AttendanceEntryFactory> */
    use HasFactory;

    protected static function newFactory(): AttendanceEntryFactory
    {
        return AttendanceEntryFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'regular_minutes' => 'integer',
            'overtime_minutes' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /** @return BelongsToMany<PayrollEntry, $this> */
    public function payrollEntries(): BelongsToMany
    {
        return $this->belongsToMany(PayrollEntry::class, 'payroll_entry_attendance');
    }
}
