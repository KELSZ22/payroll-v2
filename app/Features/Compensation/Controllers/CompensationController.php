<?php

namespace App\Features\Compensation\Controllers;

use App\Features\Compensation\Actions\SaveCompensationAction;
use App\Features\Compensation\Models\CompensationRate;
use App\Features\Compensation\Requests\StoreCompensationRequest;
use App\Features\Employees\Services\EmployeeQueryService;
use App\Http\Controllers\Controller;
use App\Shared\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompensationController extends Controller
{
    public function index(Request $request, EmployeeQueryService $employees): Response
    {
        abort_unless($request->user()->can('compensation.view'), 403);

        return Inertia::render('compensation/index', [
            'rates' => CompensationRate::query()->with('employee:id,first_name,last_name,employee_number,user_id')
                ->whereIn('employee_id', $employees->visible($request->user())->select('id'))
                ->orderByDesc('effective_on')->orderByDesc('id')->paginate(20)->through(fn (CompensationRate $rate): array => [
                    ...$rate->only(['id', 'employee_id', 'currency', 'overtime_multiplier_bps', 'status', 'reason']),
                    'employee_name' => $rate->employee->full_name,
                    'hourly_rate' => Money::decimal($rate->hourly_rate_minor),
                    'effective_on' => $rate->effective_on->toDateString(),
                    'can_update' => $request->user()->can('compensation.update') && $employees->canManage($request->user(), $rate->employee) && $rate->status === 'pending',
                    'can_approve' => $request->user()->can('compensation.approve') && $employees->canManage($request->user(), $rate->employee)
                        && $rate->created_by !== $request->user()->id && $rate->employee->user_id !== $request->user()->id && $rate->status === 'pending',
                ]),
            'employees' => $employees->visible($request->user())->orderBy('last_name')->get(['id', 'first_name', 'last_name', 'employee_number']),
            'can' => ['create' => $request->user()->can('compensation.create')],
        ]);
    }

    public function store(StoreCompensationRequest $request, SaveCompensationAction $save): RedirectResponse
    {
        $save->handle($request->user(), $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Pay rate recorded for independent approval.')]);

        return to_route('compensation.index');
    }

    public function update(StoreCompensationRequest $request, CompensationRate $compensationRate, SaveCompensationAction $save): RedirectResponse
    {
        $save->handle($request->user(), $request->validated(), $compensationRate);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Pending pay rate corrected.')]);

        return to_route('compensation.index');
    }

    public function approve(Request $request, CompensationRate $compensationRate, SaveCompensationAction $save): RedirectResponse
    {
        $save->approve($request->user(), $compensationRate);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Pay rate approved.')]);

        return to_route('compensation.index');
    }
}
