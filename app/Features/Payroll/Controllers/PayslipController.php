<?php

namespace App\Features\Payroll\Controllers;

use App\Features\Payroll\Models\PayrollEntry;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PayslipController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('payroll/payslips', [
            'payslips' => PayrollEntry::query()->whereHas('employee', fn ($query) => $query->where('user_id', $request->user()->id))
                ->whereHas('run', fn ($query) => $query->where('status', 'released'))
                ->with('run:id,name,currency,period_start,period_end')->latest('id')->paginate(20)
                ->through(fn (PayrollEntry $entry): array => [...$entry->only(['id', 'gross_minor', 'deductions_minor', 'net_minor']), 'run' => $entry->run]),
        ]);
    }

    public function show(Request $request, PayrollEntry $payrollEntry): Response
    {
        $run = $payrollEntry->run;
        $ownsReleasedSlip = $payrollEntry->employee->user_id === $request->user()->id && $run->status === 'released';
        abort_unless($ownsReleasedSlip || $request->user()->can('view', $run), 403);

        return Inertia::render('payroll/payslip', ['entry' => $payrollEntry->only(['id', 'snapshot', 'gross_minor', 'deductions_minor', 'net_minor']), 'run' => $run->only(['id', 'name', 'status', 'currency', 'period_start', 'period_end'])]);
    }
}
