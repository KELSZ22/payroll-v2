<?php

namespace App\Features\Departments\Controllers;

use App\Features\Departments\Actions\ArchiveDepartmentAction;
use App\Features\Departments\Actions\RestoreDepartmentAction;
use App\Features\Departments\Models\Department;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DepartmentArchiveController extends Controller
{
    public function store(Request $request, Department $department, ArchiveDepartmentAction $archiveDepartment): RedirectResponse
    {
        $this->authorize('archive', $department);

        $archiveDepartment->handle($request->user(), $department);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Department archived.')]);

        return to_route('departments.show', $department);
    }

    public function destroy(Request $request, Department $department, RestoreDepartmentAction $restoreDepartment): RedirectResponse
    {
        $this->authorize('restore', $department);

        $restoreDepartment->handle($request->user(), $department);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Department restored.')]);

        return to_route('departments.show', $department);
    }
}
