<?php

namespace App\Features\Departments\Models;

use App\Features\Employees\Models\Employee;
use App\Shared\Enums\DepartmentAssignmentType;
use Database\Factories\DepartmentAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $employee_id
 * @property int $department_id
 * @property DepartmentAssignmentType $assignment_type
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 * @property-read Employee $employee
 * @property-read Department $department
 */
#[Fillable(['employee_id', 'department_id', 'assignment_type', 'starts_on', 'ends_on'])]
class DepartmentAssignment extends Model
{
    /** @use HasFactory<DepartmentAssignmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assignment_type' => DepartmentAssignmentType::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    protected static function newFactory(): DepartmentAssignmentFactory
    {
        return DepartmentAssignmentFactory::new();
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
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereDate('starts_on', '<=', now())
            ->where(function (Builder $query): void {
                $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', now());
            });
    }
}
