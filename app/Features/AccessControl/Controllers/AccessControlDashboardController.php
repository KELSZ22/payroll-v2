<?php

namespace App\Features\AccessControl\Controllers;

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\AccessControl\Models\Permission;
use App\Features\AccessControl\Models\Role;
use App\Features\AccessControl\Services\EffectiveAccessService;
use App\Features\AuditLogs\Models\AuditLog;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccessControlDashboardController extends Controller
{
    public function __invoke(Request $request, EffectiveAccessService $effectiveAccessService): Response
    {
        abort_unless($request->user()->can('viewAny', Role::class) || $request->user()->can('viewAny', Permission::class), 403);

        $previewUserId = $request->integer('user_id') ?: $request->user()->id;
        $previewUser = User::query()->find($previewUserId);

        return Inertia::render('settings/access-control/index', [
            'stats' => [
                'roles' => Role::query()->count(),
                'permissions' => Permission::query()->count(),
                'assignments' => AccessScopeAssignment::query()->count(),
                'users' => User::query()->count(),
            ],
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'preview' => $previewUser ? $effectiveAccessService->preview($previewUser, $request->user()) : null,
            'history' => AuditLog::query()
                ->with('actor:id,name')
                ->latest('id')
                ->limit(12)
                ->get()
                ->map(fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'actor' => $log->actor?->name,
                    'created_at' => $log->created_at->toDayDateTimeString(),
                    'new_values' => $log->new_values,
                ]),
        ]);
    }
}
