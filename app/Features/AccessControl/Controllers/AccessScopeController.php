<?php

namespace App\Features\AccessControl\Controllers;

use App\Features\AccessControl\Actions\CreateAccessScopeAction;
use App\Features\AccessControl\Actions\DeleteAccessScopeAction;
use App\Features\AccessControl\Actions\UpdateAccessScopeAction;
use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\AccessControl\Requests\StoreAccessScopeRequest;
use App\Features\AccessControl\Requests\UpdateAccessScopeRequest;
use App\Features\Departments\Models\Department;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccessScopeController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', AccessScopeAssignment::class);

        return Inertia::render('settings/access-control/scopes', [
            'assignments' => AccessScopeAssignment::query()
                ->with(['user:id,name,email', 'departments:id,name,code'])
                ->latest('id')
                ->get()
                ->map(fn (AccessScopeAssignment $assignment): array => [
                    'id' => $assignment->id,
                    'scope_type' => $assignment->scope_type->value,
                    'scope_label' => $assignment->scope_type->label(),
                    'starts_at' => $assignment->starts_at?->toDateString(),
                    'ends_at' => $assignment->ends_at?->toDateString(),
                    'is_active' => $assignment->isActive(),
                    'user' => [
                        'id' => $assignment->user->id,
                        'name' => $assignment->user->name,
                        'email' => $assignment->user->email,
                    ],
                    'departments' => $assignment->departments->map(fn (Department $department): array => [
                        'id' => $department->id,
                        'name' => $department->name,
                        'code' => $department->code,
                    ])->values(),
                ]),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'departments' => Department::query()->orderBy('path')->get(['id', 'name', 'code', 'depth']),
            'scopeTypes' => collect(AccessScopeType::cases())->map(fn (AccessScopeType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
                'requires_departments' => $type->requiresDepartments(),
            ]),
            'canManage' => $request->user()?->can('create', AccessScopeAssignment::class) ?? false,
        ]);
    }

    public function store(StoreAccessScopeRequest $request, CreateAccessScopeAction $createScope): RedirectResponse
    {
        $createScope->handle($request->user(), [
            'user_id' => $request->integer('user_id'),
            'scope_type' => $request->string('scope_type')->toString(),
            'department_ids' => array_values(array_map(intval(...), $request->validated('department_ids') ?? [])),
            'starts_at' => $request->filled('starts_at') ? $request->string('starts_at')->toString() : null,
            'ends_at' => $request->filled('ends_at') ? $request->string('ends_at')->toString() : null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Access scope saved.')]);

        return to_route('access-control.scopes.index');
    }

    public function update(UpdateAccessScopeRequest $request, AccessScopeAssignment $accessScopeAssignment, UpdateAccessScopeAction $updateScope): RedirectResponse
    {
        $updateScope->handle($request->user(), $accessScopeAssignment, [
            'scope_type' => $request->string('scope_type')->toString(),
            'department_ids' => array_values(array_map(intval(...), $request->validated('department_ids') ?? [])),
            'starts_at' => $request->filled('starts_at') ? $request->string('starts_at')->toString() : null,
            'ends_at' => $request->filled('ends_at') ? $request->string('ends_at')->toString() : null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Access scope updated.')]);

        return to_route('access-control.scopes.index');
    }

    public function destroy(Request $request, AccessScopeAssignment $accessScopeAssignment, DeleteAccessScopeAction $deleteScope): RedirectResponse
    {
        $this->authorize('delete', $accessScopeAssignment);

        $deleteScope->handle($request->user(), $accessScopeAssignment);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Access scope removed.')]);

        return to_route('access-control.scopes.index');
    }
}
