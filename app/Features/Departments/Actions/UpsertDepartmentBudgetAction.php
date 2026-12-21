<?php

namespace App\Features\Departments\Actions;

use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentBudget;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpsertDepartmentBudgetAction
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @param  array{
     *     fiscal_year: int,
     *     amount: float|int|string,
     *     labor_cost_allocation: float|int|string,
     *     notes?: string|null
     * }  $data
     */
    public function handle(User $actor, Department $department, array $data): DepartmentBudget
    {
        return DB::transaction(function () use ($actor, $department, $data): DepartmentBudget {
            $budget = $department->budgets()->firstOrNew([
                'fiscal_year' => $data['fiscal_year'],
            ]);

            $oldValues = $budget->exists
                ? $budget->only(['fiscal_year', 'amount', 'labor_cost_allocation', 'notes'])
                : [];

            $budget->fill([
                'amount' => $data['amount'],
                'labor_cost_allocation' => $data['labor_cost_allocation'],
                'notes' => $data['notes'] ?? null,
            ])->save();

            $this->auditLogger->record(
                action: $oldValues === [] ? 'department.budget_created' : 'department.budget_updated',
                auditable: $department,
                oldValues: $oldValues,
                newValues: $budget->only(['fiscal_year', 'amount', 'labor_cost_allocation', 'notes']),
                actor: $actor,
            );

            return $budget->refresh();
        });
    }
}
