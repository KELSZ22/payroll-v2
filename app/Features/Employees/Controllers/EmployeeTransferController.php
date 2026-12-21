<?php

namespace App\Features\Employees\Controllers;

use App\Features\Departments\Actions\TransferDepartmentMemberAction;
use App\Features\Departments\Models\Department;
use App\Features\Employees\Models\Employee;
use App\Features\Employees\Requests\EmployeeTransferRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class EmployeeTransferController extends Controller
{
    public function store(EmployeeTransferRequest $request, Employee $employee, TransferDepartmentMemberAction $transfer): RedirectResponse
    {
        $department = Department::query()->findOrFail($request->integer('from_department_id'));
        $transfer->handle($request->user(), $department, [
            'employee_id' => $employee->id,
            'to_department_id' => $request->integer('to_department_id'),
            'effective_on' => $request->string('effective_on')->toString(),
            'reason' => $request->string('reason')->toString(),
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Employee transfer recorded.')]);

        return to_route('employees.show', $employee);
    }
}
