<?php

namespace App\Features\Payroll\Controllers;

use App\Features\Attendance\Models\AttendanceEntry;
use App\Features\Payroll\Actions\ProcessPayrollRunAction;
use App\Features\Payroll\Models\PayrollAdjustment;
use App\Features\Payroll\Models\PayrollEntry;
use App\Features\Payroll\Models\PayrollRun;
use App\Features\Payroll\Requests\StorePayrollAdjustmentRequest;
use App\Features\Payroll\Requests\StorePayrollRunRequest;
use App\Http\Controllers\Controller;
use App\Shared\Support\WorkforceScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PayrollRunController extends Controller
{
    public function index(Request $request, WorkforceScope $scope): Response
    {
        $this->authorize('viewAny', PayrollRun::class);

        return Inertia::render('payroll/index', [
            'runs' => $scope->departments(PayrollRun::query(), $request->user())->with('department:id,name')->latest('id')->paginate(20),
            'departments' => $scope->departmentOptions($request->user()),
            'can' => ['create' => $request->user()->can('create', PayrollRun::class)],
        ]);
    }

    public function store(StorePayrollRunRequest $request, ProcessPayrollRunAction $process): RedirectResponse
    {
        $run = $process->create($request->user(), $request->validated());

        return to_route('payroll.show', $run);
    }

    public function show(Request $request, PayrollRun $payrollRun): Response
    {
        $this->authorize('view', $payrollRun);
        $payrollRun->load(['department:id,name', 'approvalRequest']);

        return Inertia::render('payroll/show', [
            'run' => $payrollRun,
            'entries' => $payrollRun->entries()->orderBy('id')->get()->map(fn (PayrollEntry $entry): array => [
                ...$entry->only(['id', 'gross_minor', 'deductions_minor', 'net_minor']),
                'employee' => $entry->snapshot['employee'],
            ]),
            'adjustments' => $payrollRun->adjustments()->with('employee:id,first_name,last_name')->orderBy('id')->get()->map(fn (PayrollAdjustment $adjustment): array => [
                ...$adjustment->only(['id', 'employee_id', 'kind', 'code', 'description', 'amount_minor']),
                'employee_name' => $adjustment->employee->full_name,
            ]),
            'employees' => AttendanceEntry::query()->where('department_id', $payrollRun->department_id)
                ->whereDate('work_date', '>=', $payrollRun->period_start->toDateString())->whereDate('work_date', '<=', $payrollRun->period_end->toDateString())
                ->with('employee:id,first_name,last_name,employee_number')->get()->pluck('employee')->unique('id')->values(),
            'can' => collect(['calculate', 'submit', 'finalize', 'release', 'cancel'])
                ->mapWithKeys(fn (string $ability): array => [$ability => $request->user()->can($ability, $payrollRun)]),
        ]);
    }

    public function adjustment(StorePayrollAdjustmentRequest $request, PayrollRun $payrollRun, ProcessPayrollRunAction $process): RedirectResponse
    {
        $process->adjustment($request->user(), $payrollRun, $request->validated());

        return to_route('payroll.show', $payrollRun);
    }

    public function removeAdjustment(Request $request, PayrollRun $payrollRun, PayrollAdjustment $adjustment, ProcessPayrollRunAction $process): RedirectResponse
    {
        $process->removeAdjustment($request->user(), $payrollRun, $adjustment);

        return to_route('payroll.show', $payrollRun);
    }

    public function calculate(Request $request, PayrollRun $payrollRun, ProcessPayrollRunAction $process): RedirectResponse
    {
        $process->calculate($request->user(), $payrollRun);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payroll calculated. The inputs and results are now frozen.')]);

        return to_route('payroll.show', $payrollRun);
    }

    public function submit(Request $request, PayrollRun $payrollRun, ProcessPayrollRunAction $process): RedirectResponse
    {
        $this->authorize('submit', $payrollRun);
        $request->validate(['policies_reviewed' => ['required', 'accepted']]);
        $process->submit($request->user(), $payrollRun);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payroll submitted for approval.')]);

        return to_route('payroll.show', $payrollRun);
    }

    public function finalize(Request $request, PayrollRun $payrollRun, ProcessPayrollRunAction $process): RedirectResponse
    {
        $process->finalize($request->user(), $payrollRun);

        return to_route('payroll.show', $payrollRun);
    }

    public function release(Request $request, PayrollRun $payrollRun, ProcessPayrollRunAction $process): RedirectResponse
    {
        $process->release($request->user(), $payrollRun);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payroll released. Employees can now view their payslips.')]);

        return to_route('payroll.show', $payrollRun);
    }

    public function cancel(Request $request, PayrollRun $payrollRun, ProcessPayrollRunAction $process): RedirectResponse
    {
        $process->cancel($request->user(), $payrollRun);

        return to_route('payroll.show', $payrollRun);
    }
}
