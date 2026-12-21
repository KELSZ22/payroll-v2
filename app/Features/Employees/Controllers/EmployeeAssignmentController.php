<?php

namespace App\Features\Employees\Controllers;

use App\Features\Departments\Actions\AssignDepartmentMemberAction;
use App\Features\Departments\Models\Department;
use App\Features\Employees\Models\Employee;
use App\Features\Employees\Requests\EmployeeAssignmentRequest;
use App\Features\Employees\Services\EmployeeQueryService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class EmployeeAssignmentController extends Controller
{
    public function store(EmployeeAssignmentRequest $request, Employee $employee, EmployeeQueryService $employees, AssignDepartmentMemberAction $assign): RedirectResponse
    {
        $department = Department::query()->findOrFail($request->integer('department_id'));
        $ids = $employees->departmentIds($request->user());
        abort_unless($ids === null || in_array($department->id, $ids, true), 403);
        $assign->handle($request->user(), $department, [
            'employee_id' => $employee->id,
            'assignment_type' => $request->string('assignment_type')->toString(),
            'starts_on' => $request->string('starts_on')->toString(),
            'ends_on' => $request->filled('ends_on') ? $request->string('ends_on')->toString() : null,
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Department assignment added.')]);

        return to_route('employees.show', $employee);
    }
}
