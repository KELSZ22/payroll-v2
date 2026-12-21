<?php

namespace App\Features\AccessControl\Controllers;

use App\Features\AccessControl\Actions\AssignUserRolesAction;
use App\Features\AccessControl\Models\Role;
use App\Features\AccessControl\Requests\AssignUserRolesRequest;
use App\Features\AccessControl\Services\EffectiveAccessService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoleAssignmentController extends Controller
{
    public function index(Request $request, EffectiveAccessService $effectiveAccessService): Response
    {
        $this->authorize('assign', Role::class);

        $selectedUser = $request->integer('user_id')
            ? User::query()->find($request->integer('user_id'))
            : User::query()->orderBy('name')->first();

        return Inertia::render('settings/access-control/assignments', [
            'users' => User::query()
                ->with('roles:id,name')
                ->orderBy('name')
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->roles->pluck('name')->values(),
                ]),
            'roles' => Role::query()->orderBy('name')->get(['id', 'name']),
            'selectedUser' => $selectedUser ? $effectiveAccessService->preview($selectedUser, $request->user()) : null,
        ]);
    }

    public function update(AssignUserRolesRequest $request, User $user, AssignUserRolesAction $assignRoles): RedirectResponse
    {
        $assignRoles->handle($request->user(), $user, $request->validated('roles'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User roles updated.')]);

        return to_route('access-control.assignments.index', ['user_id' => $user->id]);
    }
}
