<?php

namespace App\Features\Departments\Models;

use Database\Factories\DepartmentBudgetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $department_id
 * @property int $fiscal_year
 * @property string $amount
 * @property string $labor_cost_allocation
 * @property string|null $notes
 */
#[Fillable(['department_id', 'fiscal_year', 'amount', 'labor_cost_allocation', 'notes'])]
class DepartmentBudget extends Model
{
    /** @use HasFactory<DepartmentBudgetFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'labor_cost_allocation' => 'decimal:2',
        ];
    }

    protected static function newFactory(): DepartmentBudgetFactory
    {
        return DepartmentBudgetFactory::new();
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
