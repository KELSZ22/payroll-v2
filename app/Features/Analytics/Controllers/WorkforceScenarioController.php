<?php

namespace App\Features\Analytics\Controllers;

use App\Features\Analytics\Models\WorkforceScenario;
use App\Features\Analytics\Requests\StoreWorkforceScenarioRequest;
use App\Features\Analytics\Services\PayrollInsightService;
use App\Features\Analytics\Services\WorkforceScenarioService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkforceScenarioController extends Controller
{
    public function index(Request $request, PayrollInsightService $insights): Response
    {
        $insights->authorize($request->user());
        $request->validate(['as_of' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']]);
        $asOf = $request->filled('as_of') ? $request->string('as_of')->toString() : today()->toDateString();

        return Inertia::render('analytics/workforce', [
            'asOf' => $asOf,
            'workforce' => $insights->workforce($request->user(), $asOf),
            'baselines' => $insights->runs($request->user())->where('status', 'released')->whereHas('entries')->latest('id')->get(['id', 'name', 'currency']),
            'scenarios' => WorkforceScenario::query()->whereIn('payroll_run_id', $insights->runs($request->user())->select('id'))->with('run:id,name,currency')->latest('id')->paginate(15),
            'canCreate' => $request->user()->can('payroll.calculate'),
        ]);
    }

    public function store(StoreWorkforceScenarioRequest $request, WorkforceScenarioService $scenarios): RedirectResponse
    {
        $scenario = $scenarios->create($request->user(), $request->validated());

        return to_route('analytics.scenarios.show', $scenario);
    }

    public function show(Request $request, WorkforceScenario $scenario, PayrollInsightService $insights): Response
    {
        $insights->authorize($request->user(), $scenario->run);

        return Inertia::render('analytics/scenario', ['scenario' => $scenario->load('run:id,name,currency')]);
    }
}
