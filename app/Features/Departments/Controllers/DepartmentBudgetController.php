<?php

namespace App\Features\Departments\Controllers;

use App\Features\Departments\Actions\UpsertDepartmentBudgetAction;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Requests\UpsertDepartmentBudgetRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DepartmentBudgetController extends Controller
{
    public function store(UpsertDepartmentBudgetRequest $request, Department $department, UpsertDepartmentBudgetAction $upsertBudget): RedirectResponse
    {
        $upsertBudget->handle($request->user(), $department, [
            'fiscal_year' => $request->integer('fiscal_year'),
            'amount' => $request->string('amount')->toString(),
            'labor_cost_allocation' => $request->string('labor_cost_allocation')->toString(),
            'notes' => $request->filled('notes') ? $request->string('notes')->toString() : null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Department budget saved.')]);

        return back();
    }
}
