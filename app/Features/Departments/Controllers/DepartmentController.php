<?php

namespace App\Features\Departments\Controllers;

use App\Features\Departments\Actions\CreateDepartmentAction;
use App\Features\Departments\Actions\UpdateDepartmentAction;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentAssignment;
use App\Features\Departments\Models\DepartmentBudget;
use App\Features\Departments\Models\DepartmentManager;
use App\Features\Departments\Models\DepartmentTransfer;
use App\Features\Departments\Requests\StoreDepartmentRequest;
use App\Features\Departments\Requests\UpdateDepartmentRequest;
use App\Features\Departments\Services\DepartmentQueryService;
use App\Features\Employees\Models\Employee;
use App\Features\Employees\Services\EmployeeQueryService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Shared\Enums\DepartmentAssignmentType;
use App\Shared\Enums\DepartmentManagerRole;
use App\Shared\Enums\DepartmentStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentController extends Controller
{
    public function index(Request $request, DepartmentQueryService $departments): Response
    {
        $this->authorize('viewAny', Department::class);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $visible = $departments->visibleDepartments($user);

        return Inertia::render('departments/index', [
            'tree' => $departments->tree($visible),
            'departments' => $visible->map(fn (Department $department): array => [
                'id' => $department->id,
                'name' => $department->name,
                'code' => $department->code,
                'status' => $department->status->value,
                'depth' => $department->depth,
                'parent' => $department->parent === null ? null : [
                    'id' => $department->parent->id,
                    'name' => $department->parent->name,
                    'code' => $department->parent->code,
                ],
                'children_count' => (int) $department->children_count,
                'active_members_count' => (int) $department->active_members_count,
                'active_managers_count' => (int) $department->active_managers_count,
            ])->values()->all(),
            'can' => [
                'create' => $user->can('create', Department::class),
            ],
        ]);
    }

    public function create(Request $request, DepartmentQueryService $departments): Response
    {
        $this->authorize('create', Department::class);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('departments/create', [
            'parents' => $departments->parentOptions($user),
            'statuses' => [
                ['value' => DepartmentStatus::Active->value, 'label' => 'Active'],
                ['value' => DepartmentStatus::Inactive->value, 'label' => 'Inactive'],
            ],
        ]);
    }

    public function store(StoreDepartmentRequest $request, CreateDepartmentAction $createDepartment): RedirectResponse
    {
        $department = $createDepartment->handle($request->user(), [
            'name' => $request->string('name')->toString(),
            'code' => $request->string('code')->toString(),
            'parent_id' => $request->filled('parent_id') ? $request->integer('parent_id') : null,
            'description' => $request->filled('description') ? $request->string('description')->toString() : null,
            'status' => $request->string('status')->toString(),
            'requires_payroll_approval' => $request->boolean('requires_payroll_approval'),
            'sort_order' => $request->integer('sort_order'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Department created.')]);

        return to_route('departments.show', $department);
    }

    public function show(Request $request, Department $department, DepartmentQueryService $departments, EmployeeQueryService $employees): Response
    {
        $this->authorize('view', $department);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $department->load([
            'parent:id,name,code',
            'children' => fn ($query) => $query->orderBy('sort_order')->orderBy('name'),
            'managers' => fn ($query) => $query->with('user:id,name,email')->latest('starts_on'),
            'assignments' => fn ($query) => $query->with('employee')->latest('starts_on'),
            'budgets',
        ]);

        $transfers = DepartmentTransfer::query()
            ->with(['employee', 'fromDepartment:id,name,code', 'toDepartment:id,name,code'])
            ->where(function ($query) use ($department): void {
                $query->where('from_department_id', $department->id)
                    ->orWhere('to_department_id', $department->id);
            })
            ->latest('effective_on')
            ->limit(20)
            ->get();

        return Inertia::render('departments/show', [
            'department' => [
                'id' => $department->id,
                'name' => $department->name,
                'code' => $department->code,
                'description' => $department->description,
                'status' => $department->status->value,
                'requires_payroll_approval' => $department->requires_payroll_approval,
                'depth' => $department->depth,
                'path' => $department->path,
                'parent' => $department->parent === null ? null : [
                    'id' => $department->parent->id,
                    'name' => $department->parent->name,
                    'code' => $department->parent->code,
                ],
                'children' => $department->children->map(fn (Department $child): array => [
                    'id' => $child->id,
                    'name' => $child->name,
                    'code' => $child->code,
                    'status' => $child->status->value,
                ])->values(),
                'managers' => $department->managers->map(fn (DepartmentManager $manager): array => [
                    'id' => $manager->id,
                    'role' => $manager->role->value,
                    'is_primary' => $manager->is_primary,
                    'starts_on' => $manager->starts_on->toDateString(),
                    'ends_on' => $manager->ends_on?->toDateString(),
                    'user' => [
                        'id' => $manager->user->id,
                        'name' => $manager->user->name,
                        'email' => $manager->user->email,
                    ],
                ])->values(),
                'members' => $department->assignments->map(fn (DepartmentAssignment $assignment): array => [
                    'id' => $assignment->id,
                    'assignment_type' => $assignment->assignment_type->value,
                    'starts_on' => $assignment->starts_on->toDateString(),
                    'ends_on' => $assignment->ends_on?->toDateString(),
                    'employee' => [
                        'id' => $assignment->employee->id,
                        'name' => $assignment->employee->full_name,
                        'employee_number' => $assignment->employee->employee_number,
                        'email' => $assignment->employee->email,
                    ],
                ])->values(),
                'budgets' => $department->budgets->map(fn (DepartmentBudget $budget): array => [
                    'id' => $budget->id,
                    'fiscal_year' => $budget->fiscal_year,
                    'amount' => $budget->amount,
                    'labor_cost_allocation' => $budget->labor_cost_allocation,
                    'notes' => $budget->notes,
                ])->values(),
                'transfers' => $transfers->map(fn (DepartmentTransfer $transfer): array => [
                    'id' => $transfer->id,
                    'effective_on' => $transfer->effective_on->toDateString(),
                    'assignment_type' => $transfer->assignment_type->value,
                    'reason' => $transfer->reason,
                    'employee' => [
                        'id' => $transfer->employee->id,
                        'name' => $transfer->employee->full_name,
                    ],
                    'from' => [
                        'id' => $transfer->fromDepartment->id,
                        'name' => $transfer->fromDepartment->name,
                    ],
                    'to' => [
                        'id' => $transfer->toDepartment->id,
                        'name' => $transfer->toDepartment->name,
                    ],
                ])->values(),
            ],
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'employees' => $employees->visible($user)->orderBy('last_name')->orderBy('first_name')->get()->map(fn (Employee $employee): array => [
                'id' => $employee->id,
                'name' => $employee->full_name,
                'employee_number' => $employee->employee_number,
            ])->values(),
            'destinationDepartments' => $departments->parentOptions($user),
            'managerRoles' => collect(DepartmentManagerRole::cases())->map(fn (DepartmentManagerRole $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
            ])->values(),
            'assignmentTypes' => collect(DepartmentAssignmentType::cases())->map(fn (DepartmentAssignmentType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ])->values(),
            'can' => [
                'update' => $user->can('update', $department),
                'archive' => $user->can('archive', $department),
                'restore' => $user->can('restore', $department),
                'manageMembers' => $user->can('manageMembers', $department),
                'manageManagers' => $user->can('manageManagers', $department),
                'manageBudgets' => $user->can('manageBudgets', $department),
            ],
        ]);
    }

    public function edit(Request $request, Department $department, DepartmentQueryService $departments): Response
    {
        $this->authorize('update', $department);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('departments/edit', [
            'department' => [
                'id' => $department->id,
                'name' => $department->name,
                'code' => $department->code,
                'description' => $department->description,
                'status' => $department->status->value,
                'requires_payroll_approval' => $department->requires_payroll_approval,
                'parent_id' => $department->parent_id,
                'sort_order' => $department->sort_order,
            ],
            'parents' => $departments->parentOptions($user, $department),
            'statuses' => [
                ['value' => DepartmentStatus::Active->value, 'label' => 'Active'],
                ['value' => DepartmentStatus::Inactive->value, 'label' => 'Inactive'],
            ],
        ]);
    }

    public function update(UpdateDepartmentRequest $request, Department $department, UpdateDepartmentAction $updateDepartment): RedirectResponse
    {
        $updateDepartment->handle($request->user(), $department, [
            'name' => $request->string('name')->toString(),
            'code' => $request->string('code')->toString(),
            'parent_id' => $request->filled('parent_id') ? $request->integer('parent_id') : null,
            'description' => $request->filled('description') ? $request->string('description')->toString() : null,
            'status' => $request->string('status')->toString(),
            'requires_payroll_approval' => $request->boolean('requires_payroll_approval'),
            'sort_order' => $request->integer('sort_order'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Department updated.')]);

        return to_route('departments.show', $department);
    }
}
