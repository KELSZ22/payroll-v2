<?php

namespace App\Features\Departments\Models;

use App\Features\Employees\Models\Employee;
use App\Models\User;
use App\Shared\Enums\DepartmentAssignmentType;
use Database\Factories\DepartmentTransferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $employee_id
 * @property int $from_department_id
 * @property int $to_department_id
 * @property DepartmentAssignmentType $assignment_type
 * @property Carbon $effective_on
 * @property string|null $reason
 * @property int|null $transferred_by
 */
#[Fillable([
    'employee_id',
    'from_department_id',
    'to_department_id',
    'assignment_type',
    'effective_on',
    'reason',
    'transferred_by',
])]
class DepartmentTransfer extends Model
{
    /** @use HasFactory<DepartmentTransferFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assignment_type' => DepartmentAssignmentType::class,
            'effective_on' => 'date',
        ];
    }

    protected static function newFactory(): DepartmentTransferFactory
    {
        return DepartmentTransferFactory::new();
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function fromDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'from_department_id');
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function toDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'to_department_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function transferredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }
}
