<?php

namespace App\Features\Analytics\Controllers;

use App\Features\Analytics\Models\PayrollAnomalyScan;
use App\Features\Analytics\Services\PayrollAnomalyDetector;
use App\Features\Analytics\Services\PayrollInsightService;
use App\Features\AuditLogs\Services\AuditLogger;
use App\Features\Payroll\Models\PayrollRun;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PayrollAnomalyController extends Controller
{
    public function index(Request $request, PayrollRun $payrollRun, PayrollInsightService $insights, PayrollAnomalyDetector $detector): Response
    {
        $insights->authorize($request->user(), $payrollRun);

        return Inertia::render('analytics/anomalies', [
            'run' => $payrollRun->only(['id', 'name', 'status', 'currency']),
            'scans' => PayrollAnomalyScan::query()->where('payroll_run_id', $payrollRun->id)->with('reviews')->latest('id')->paginate(10),
            'rules' => $detector->rules(),
            'canReview' => $request->user()->can('payroll.review'),
        ]);
    }

    public function store(Request $request, PayrollRun $payrollRun, PayrollInsightService $insights, PayrollAnomalyDetector $detector, AuditLogger $audit): RedirectResponse
    {
        $insights->authorize($request->user(), $payrollRun);
        abort_unless($request->user()->can('payroll.review'), 403);
        DB::transaction(function () use ($request, $payrollRun, $detector, $audit): void {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($payrollRun->id);
            if (! $run->entries()->exists()) {
                throw ValidationException::withMessages(['scan' => 'Calculate payroll before running anomaly checks.']);
            }
            $scan = PayrollAnomalyScan::query()->create(['payroll_run_id' => $run->id, 'created_by' => $request->user()->id,
                'version' => PayrollAnomalyDetector::VERSION, 'findings' => $detector->detect($run), 'rules' => $detector->rules()]);
            $audit->record('payroll.anomaly_scanned', $scan, [], ['run_id' => $run->id, 'finding_count' => count($scan->findings)], $request->user());
        });

        return to_route('analytics.anomalies.index', $payrollRun);
    }

    public function review(Request $request, PayrollAnomalyScan $scan, PayrollInsightService $insights, AuditLogger $audit): RedirectResponse
    {
        $insights->authorize($request->user(), $scan->run);
        abort_unless($request->user()->can('payroll.review'), 403);
        $data = $request->validate(['finding_key' => ['required', 'string', Rule::in(array_column($scan->findings, 'key'))],
            'decision' => ['required', Rule::in(['acknowledged', 'dismissed'])], 'note' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($request, $scan, $data, $audit): void {
            $scan = PayrollAnomalyScan::query()->lockForUpdate()->findOrFail($scan->id);
            $existing = $scan->reviews()->where('finding_key', $data['finding_key'])->first();
            if ($existing !== null) {
                if ($existing->reviewed_by === $request->user()->id && $existing->decision === $data['decision'] && $existing->note === $data['note']) {
                    return;
                }
                throw ValidationException::withMessages(['review' => 'This finding has already been reviewed. Run a new scan to review it again.']);
            }
            $review = $scan->reviews()->create([...$data, 'reviewed_by' => $request->user()->id]);
            $audit->record('payroll.anomaly_reviewed', $review, [], ['scan_id' => $scan->id, 'finding_key' => $data['finding_key'], 'decision' => $data['decision']], $request->user());
        });

        return to_route('analytics.anomalies.index', $scan->run);
    }
}
