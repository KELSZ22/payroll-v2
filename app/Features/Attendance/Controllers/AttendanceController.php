<?php

namespace App\Features\Attendance\Controllers;

use App\Features\Attendance\Actions\SaveAttendanceAction;
use App\Features\Attendance\Models\AttendanceEntry;
use App\Features\Attendance\Requests\SaveAttendanceRequest;
use App\Http\Controllers\Controller;
use App\Shared\Support\WorkforceScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request, WorkforceScope $scope): Response
    {
        abort_unless($request->user()->can('attendance.view'), 403);

        return Inertia::render('attendance/index', [
            'entries' => $scope->departments(AttendanceEntry::query(), $request->user(), ownRecords: true)
                ->withExists('payrollEntries')->with(['employee:id,employee_number,first_name,last_name,user_id', 'department:id,name'])
                ->orderByDesc('work_date')->orderByDesc('id')->paginate(20)->through(fn (AttendanceEntry $entry): array => [
                    ...$entry->only(['id', 'employee_id', 'department_id', 'regular_minutes', 'overtime_minutes', 'status', 'notes']),
                    'employee_name' => $entry->employee->full_name,
                    'department_name' => $entry->department->name,
                    'work_date' => $entry->work_date->toDateString(),
                    'can_approve' => $request->user()->can('attendance.approve') && $scope->department($request->user(), $entry->department_id)
                        && $entry->recorded_by !== $request->user()->id && $entry->employee->user_id !== $request->user()->id && $entry->status === 'pending',
                    'is_locked' => (bool) $entry->payroll_entries_exists,
                    'can_update' => $request->user()->can('attendance.update') && ! $entry->payroll_entries_exists,
                ]),
            'employees' => $scope->employees($request->user())->orderBy('last_name')->get(['id', 'first_name', 'last_name', 'employee_number']),
            'departments' => $scope->departmentOptions($request->user()),
            'ownDepartments' => $scope->employees($request->user())->where('user_id', $request->user()->id)->with('assignments.department:id,name')->get()
                ->flatMap(fn ($employee) => $employee->assignments->map(fn ($assignment) => $assignment->department->only(['id', 'name'])))->unique('id')->values(),
            'can' => ['create' => $request->user()->can('attendance.create')],
        ]);
    }

    public function store(SaveAttendanceRequest $request, SaveAttendanceAction $save): RedirectResponse
    {
        $save->handle($request->user(), $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Attendance recorded for review.')]);

        return to_route('attendance.index');
    }

    public function update(SaveAttendanceRequest $request, AttendanceEntry $attendanceEntry, SaveAttendanceAction $save): RedirectResponse
    {
        $save->handle($request->user(), $request->validated(), $attendanceEntry);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Attendance updated and returned for review.')]);

        return to_route('attendance.index');
    }

    public function approve(Request $request, AttendanceEntry $attendanceEntry, SaveAttendanceAction $save): RedirectResponse
    {
        $save->approve($request->user(), $attendanceEntry);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Attendance approved.')]);

        return to_route('attendance.index');
    }
}
