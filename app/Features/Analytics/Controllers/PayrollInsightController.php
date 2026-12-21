<?php

namespace App\Features\Analytics\Controllers;

use App\Features\Analytics\Services\PayrollInsightService;
use App\Features\Payroll\Models\PayrollRun;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PayrollInsightController extends Controller
{
    public function index(Request $request, PayrollInsightService $insights): Response
    {
        $insights->authorize($request->user());
        $filters = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'], 'department_id' => ['nullable', 'integer']]);
        $from = $filters['from'] ?? today()->subYear()->toDateString();
        $to = $filters['to'] ?? today()->toDateString();
        if ($from > $to || Carbon::parse($from)->diffInDays($to) > 1096) {
            throw ValidationException::withMessages(['to' => 'Choose an ordered date range of at most three years.']);
        }

        return Inertia::render('analytics/index', [
            'analytics' => $insights->dashboard($request->user(), $from, $to, isset($filters['department_id']) ? (int) $filters['department_id'] : null),
            'filters' => ['from' => $from, 'to' => $to, 'department_id' => $filters['department_id'] ?? ''],
            'departments' => $insights->departments($request->user())->get(['id', 'name']),
        ]);
    }

    public function timeline(Request $request, PayrollInsightService $insights): Response
    {
        return Inertia::render('analytics/time-machine', [
            'runs' => $insights->runs($request->user())->whereHas('entries')->with('department:id,name')->latest('id')->paginate(20),
        ]);
    }

    public function replay(Request $request, PayrollRun $payrollRun, PayrollInsightService $insights): Response
    {
        $insights->authorize($request->user(), $payrollRun);
        $request->validate(['compare_id' => ['nullable', 'integer', 'exists:payroll_runs,id']]);
        $other = $request->filled('compare_id') ? PayrollRun::query()->findOrFail($request->integer('compare_id')) : null;

        return Inertia::render('analytics/replay', [
            'run' => $payrollRun->only(['id', 'name', 'currency', 'status', 'calculation_version', 'gross_minor', 'net_minor']),
            'history' => $insights->timeMachine($request->user(), $payrollRun, $other),
            'comparisons' => $insights->runs($request->user())->whereHas('entries')->where('currency', $payrollRun->currency)->whereKeyNot($payrollRun->id)->latest('id')->get(['id', 'name']),
        ]);
    }
}
