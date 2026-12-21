<?php

namespace App\Features\Employees\Controllers;

use App\Features\AccessControl\Services\AccessScopeService;
use App\Features\Departments\Models\Department;
use App\Features\Employees\Actions\SaveEmployeeAction;
use App\Features\Employees\Models\Employee;
use App\Features\Employees\Requests\SaveEmployeeRequest;
use App\Features\Employees\Services\EmployeeQueryService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(Request $request, EmployeeQueryService $employees): Response
    {
        $this->authorize('viewAny', Employee::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,inactive,archived'],
            'department_id' => ['nullable', 'integer'],
        ]);
        $ids = $employees->departmentIds($request->user());
        if (isset($filters['department_id'])) {
            abort_unless($ids === null || in_array((int) $filters['department_id'], $ids, true), 403);
        }
        $query = $employees->visible($request->user());
        $search = $filters['search'] ?? '';
        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('first_name', 'like', '%'.$search.'%')
                    ->orWhere('last_name', 'like', '%'.$search.'%')
                    ->orWhere('employee_number', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }
        $query->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status));
        $query->when($filters['department_id'] ?? null, fn (Builder $query, int $id) => $query->whereHas('assignments', fn (Builder $query) => $query->active()->where('department_id', $id)));

        return Inertia::render('employees/index', [
            'employees' => $query->orderBy('last_name')->orderBy('first_name')->orderBy('id')->paginate(20)->withQueryString()
                ->through(fn (Employee $employee): array => $this->profile($employee)),
            'departments' => $this->departments($request->user(), $employees),
            'filters' => $filters,
            'can' => ['create' => $request->user()->can('create', Employee::class)],
        ]);
    }

    public function create(Request $request, EmployeeQueryService $employees): Response
    {
        $this->authorize('create', Employee::class);

        return Inertia::render('employees/create', ['departments' => $this->departments($request->user(), $employees)]);
    }

    public function store(SaveEmployeeRequest $request, SaveEmployeeAction $save): RedirectResponse
    {
        $employee = $save->handle($request->user(), $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Employee created.')]);

        return to_route('employees.show', $employee);
    }

    public function show(Request $request, Employee $employee, EmployeeQueryService $employees, AccessScopeService $scopes): Response
    {
        $this->authorize('view', $employee);
        $ids = $scopes->scopeType($request->user()) === AccessScopeType::OwnRecords ? null : $employees->departmentIds($request->user());
        $assignments = $employee->assignments()->with('department:id,name')->when($ids !== null, fn (Builder $query) => $query->whereIn('department_id', $ids))->orderByDesc('starts_on')->orderByDesc('id')->get();
        $transfers = $employee->transfers()->with(['fromDepartment:id,name', 'toDepartment:id,name'])
            ->when($ids !== null, fn (Builder $query) => $query->whereIn('from_department_id', $ids)->whereIn('to_department_id', $ids))
            ->orderByDesc('effective_on')->orderByDesc('id')->get();

        return Inertia::render('employees/show', [
            'employee' => $this->profile($employee),
            'assignments' => $assignments->map(fn ($assignment): array => [
                'id' => $assignment->id,
                'department' => $assignment->department,
                'assignment_type' => $assignment->assignment_type->value,
                'starts_on' => $assignment->starts_on->toDateString(),
                'ends_on' => $assignment->ends_on?->toDateString(),
            ]),
            'transfers' => $transfers->map(fn ($transfer): array => [
                'id' => $transfer->id,
                'from' => $transfer->fromDepartment->name,
                'to' => $transfer->toDepartment->name,
                'effective_on' => $transfer->effective_on->toDateString(),
                'reason' => $transfer->reason,
            ]),
            'history' => $employee->employmentHistory()->orderByDesc('effective_on')->orderByDesc('id')->get(['id', 'event', 'effective_on', 'profile', 'created_at']),
            'departments' => $this->departments($request->user(), $employees),
            'can' => collect(['update', 'archive', 'restore', 'transfer'])->mapWithKeys(fn (string $ability): array => [$ability => $request->user()->can($ability, $employee)]),
        ]);
    }

    public function edit(Employee $employee): Response
    {
        $this->authorize('update', $employee);

        return Inertia::render('employees/edit', ['employee' => $this->profile($employee)]);
    }

    public function update(SaveEmployeeRequest $request, Employee $employee, SaveEmployeeAction $save): RedirectResponse
    {
        $save->handle($request->user(), $request->validated(), $employee);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Employee updated.')]);

        return to_route('employees.show', $employee);
    }

    /** @return array<string, mixed> */
    private function profile(Employee $employee): array
    {
        return [
            ...$employee->only(['id', 'employee_number', 'first_name', 'last_name', 'email', 'phone', 'job_title', 'employment_type']),
            'full_name' => $employee->full_name,
            'status' => $employee->status->value,
            'hired_on' => $employee->hired_on?->toDateString(),
            'ended_on' => $employee->ended_on?->toDateString(),
        ];
    }

    /** @return Collection<int, Department> */
    private function departments(User $user, EmployeeQueryService $employees): Collection
    {
        $ids = $employees->departmentIds($user);

        return Department::query()->where('status', 'active')->when($ids !== null, fn (Builder $query) => $query->whereIn('id', $ids))
            ->orderBy('name')->get(['id', 'name']);
    }
}
