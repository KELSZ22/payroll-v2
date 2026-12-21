<?php

namespace App\Features\Payroll\Models;

use App\Features\Employees\Models\Employee;
use Database\Factories\PayrollAdjustmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $payroll_run_id
 * @property int $employee_id
 * @property int $created_by
 * @property string $kind
 * @property string $code
 * @property string $description
 * @property int $amount_minor
 * @property-read Employee $employee
 * @property-read PayrollRun $run
 */
#[Fillable(['payroll_run_id', 'employee_id', 'kind', 'code', 'description', 'amount_minor', 'created_by'])]
class PayrollAdjustment extends Model
{
    /** @use HasFactory<PayrollAdjustmentFactory> */
    use HasFactory;

    protected static function newFactory(): PayrollAdjustmentFactory
    {
        return PayrollAdjustmentFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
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
}
