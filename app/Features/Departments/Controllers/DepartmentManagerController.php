<?php

namespace App\Features\Departments\Controllers;

use App\Features\Departments\Actions\AssignDepartmentManagerAction;
use App\Features\Departments\Actions\RemoveDepartmentManagerAction;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentManager;
use App\Features\Departments\Requests\StoreDepartmentManagerRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DepartmentManagerController extends Controller
{
    public function store(StoreDepartmentManagerRequest $request, Department $department, AssignDepartmentManagerAction $assignManager): RedirectResponse
    {
        $assignManager->handle($request->user(), $department, [
            'user_id' => $request->integer('user_id'),
            'role' => $request->string('role')->toString(),
            'is_primary' => $request->boolean('is_primary'),
            'starts_on' => $request->string('starts_on')->toString(),
            'ends_on' => $request->filled('ends_on') ? $request->string('ends_on')->toString() : null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Department manager assigned.')]);

        return back();
    }

    public function destroy(Request $request, Department $department, DepartmentManager $manager, RemoveDepartmentManagerAction $removeManager): RedirectResponse
    {
        $this->authorize('manageManagers', $department);

        $removeManager->handle($request->user(), $department, $manager);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Department manager removed.')]);

        return back();
    }
}
