<?php

namespace App\Features\Employees\Models;

use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Departments\Models\DepartmentTransfer;
use App\Models\User;
use App\Shared\Enums\EmployeeStatus;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $employee_number
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property EmployeeStatus $status
 * @property Carbon|null $hired_on
 * @property string|null $phone
 * @property string|null $job_title
 * @property string|null $employment_type
 * @property Carbon|null $ended_on
 * @property Carbon|null $archived_at
 * @property-read string $full_name
 */
#[Fillable(['user_id', 'employee_number', 'first_name', 'last_name', 'email', 'status', 'hired_on', 'archived_at', 'phone', 'job_title', 'employment_type', 'ended_on'])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EmployeeStatus::class,
            'hired_on' => 'date',
            'ended_on' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    protected static function newFactory(): EmployeeFactory
    {
        return EmployeeFactory::new();
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->first_name.' '.$this->last_name));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<DepartmentAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(DepartmentAssignment::class);
    }

    /**
     * @return BelongsToMany<Department, $this>
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'department_assignments')
            ->withPivot(['assignment_type', 'starts_on', 'ends_on'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<DepartmentTransfer, $this>
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(DepartmentTransfer::class);
    }

    /** @return HasMany<EmploymentHistory, $this> */
    public function employmentHistory(): HasMany
    {
        return $this->hasMany(EmploymentHistory::class);
    }

    public function isActive(): bool
    {
        return $this->status === EmployeeStatus::Active;
    }
}
