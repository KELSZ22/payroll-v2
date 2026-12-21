<?php

namespace App\Features\Payroll\Models;

use App\Features\Attendance\Models\AttendanceEntry;
use App\Features\Employees\Models\Employee;
use Database\Factories\PayrollEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $payroll_run_id
 * @property int $employee_id
 * @property array<string, mixed> $snapshot
 * @property int $gross_minor
 * @property int $deductions_minor
 * @property int $net_minor
 * @property-read Employee $employee
 * @property-read PayrollRun $run
 */
#[Fillable(['payroll_run_id', 'employee_id', 'snapshot', 'gross_minor', 'deductions_minor', 'net_minor'])]
class PayrollEntry extends Model
{
    /** @use HasFactory<PayrollEntryFactory> */
    use HasFactory;

    protected static function newFactory(): PayrollEntryFactory
    {
        return PayrollEntryFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'gross_minor' => 'integer',
            'deductions_minor' => 'integer',
            'net_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /** @return BelongsTo<PayrollRun, $this> */
    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \RuntimeException('Calculated payroll entries are immutable.');
        });
        static::deleting(function (): void {
            throw new \RuntimeException('Calculated payroll entries are immutable.');
        });
    }

    /** @return BelongsToMany<AttendanceEntry, $this> */
    public function attendance(): BelongsToMany
    {
        return $this->belongsToMany(AttendanceEntry::class, 'payroll_entry_attendance');
    }
}
