<?php

namespace App\Features\Departments\Controllers;

use App\Features\Departments\Actions\AssignDepartmentMemberAction;
use App\Features\Departments\Actions\EndDepartmentMembershipAction;
use App\Features\Departments\Actions\TransferDepartmentMemberAction;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Departments\Requests\StoreDepartmentMemberRequest;
use App\Features\Departments\Requests\TransferDepartmentMemberRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DepartmentMemberController extends Controller
{
    public function store(StoreDepartmentMemberRequest $request, Department $department, AssignDepartmentMemberAction $assignMember): RedirectResponse
    {
        $assignMember->handle($request->user(), $department, [
            'employee_id' => $request->integer('employee_id'),
            'assignment_type' => $request->string('assignment_type')->toString(),
            'starts_on' => $request->string('starts_on')->toString(),
            'ends_on' => $request->filled('ends_on') ? $request->string('ends_on')->toString() : null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Employee assigned to the department.')]);

        return back();
    }

    public function destroy(Request $request, Department $department, DepartmentAssignment $assignment, EndDepartmentMembershipAction $endMembership): RedirectResponse
    {
        $this->authorize('manageMembers', $department);

        $endMembership->handle($request->user(), $department, $assignment);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Department membership ended.')]);

        return back();
    }

    public function transfer(TransferDepartmentMemberRequest $request, Department $department, TransferDepartmentMemberAction $transferMember): RedirectResponse
    {
        $transferMember->handle($request->user(), $department, [
            'employee_id' => $request->integer('employee_id'),
            'to_department_id' => $request->integer('to_department_id'),
            'assignment_type' => $request->filled('assignment_type') ? $request->string('assignment_type')->toString() : null,
            'effective_on' => $request->string('effective_on')->toString(),
            'reason' => $request->filled('reason') ? $request->string('reason')->toString() : null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Employee transferred.')]);

        return back();
    }
}
