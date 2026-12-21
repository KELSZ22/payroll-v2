<?php

namespace App\Features\Employees\Controllers;

use App\Features\Employees\Actions\ArchiveEmployeeAction;
use App\Features\Employees\Models\Employee;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EmployeeArchiveController extends Controller
{
    public function store(Request $request, Employee $employee, ArchiveEmployeeAction $archive): RedirectResponse
    {
        $archive->handle($request->user(), $employee);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Employee archived. History has been preserved.')]);

        return to_route('employees.show', $employee);
    }

    public function destroy(Request $request, Employee $employee, ArchiveEmployeeAction $archive): RedirectResponse
    {
        $archive->handle($request->user(), $employee, restore: true);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Employee restored as inactive. Review their profile before reactivating.')]);

        return to_route('employees.show', $employee);
    }
}
