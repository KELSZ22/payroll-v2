<?php

namespace App\Shared\Support;

use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\SystemRole;

class PermissionCatalog
{
    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            'dashboard.view',
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',
            'roles.assign',
            'permissions.view',
            'permissions.assign',
            'departments.view',
            'departments.create',
            'departments.update',
            'departments.archive',
            'departments.manage-members',
            'departments.manage-managers',
            'employees.view',
            'employees.create',
            'employees.update',
            'employees.archive',
            'employees.transfer',
            'attendance.view',
            'attendance.create',
            'attendance.update',
            'attendance.approve',
            'leave.view',
            'leave.create',
            'leave.approve',
            'leave.reject',
            'payroll.view',
            'payroll.create',
            'payroll.calculate',
            'payroll.submit',
            'payroll.review',
            'payroll.approve',
            'payroll.finalize',
            'payroll.export',
            'payroll.release',
            'compensation.view',
            'compensation.create',
            'compensation.update',
            'compensation.approve',
            'approvals.view',
            'approvals.create',
            'approvals.review',
            'approvals.approve',
            'approvals.reject',
            'approvals.delegate',
            'approvals.manage-workflows',
            'reports.view',
            'reports.export',
            'audit-logs.view',
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function grouped(): array
    {
        $groups = [];

        foreach (self::all() as $permission) {
            $group = explode('.', $permission)[0];
            $groups[$group][] = $permission;
        }

        return $groups;
    }

    /**
     * @return array<string, list<string>>
     */
    public static function rolePermissions(): array
    {
        $viewPermissions = array_values(array_filter(
            self::all(),
            fn (string $permission): bool => str_ends_with($permission, '.view'),
        ));

        return [
            SystemRole::SystemAdministrator->value => self::all(),
            SystemRole::HrDirector->value => [
                'dashboard.view',
                'departments.view',
                'employees.view',
                'employees.create',
                'employees.update',
                'employees.archive',
                'employees.transfer',
                'attendance.view',
                'leave.view',
                'leave.approve',
                'leave.reject',
                'approvals.view',
                'approvals.review',
                'approvals.approve',
                'approvals.reject',
                'reports.view',
            ],
            SystemRole::HrManager->value => [
                'dashboard.view',
                'departments.view',
                'employees.view',
                'employees.create',
                'employees.update',
                'employees.archive',
                'employees.transfer',
                'attendance.view',
                'leave.view',
                'leave.approve',
                'leave.reject',
                'approvals.view',
                'approvals.review',
                'approvals.approve',
                'approvals.reject',
            ],
            SystemRole::HrOfficer->value => [
                'dashboard.view',
                'departments.view',
                'employees.view',
                'employees.create',
                'employees.update',
                'attendance.view',
                'leave.view',
                'approvals.view',
                'approvals.create',
            ],
            SystemRole::FinanceDirector->value => [
                'dashboard.view',
                'payroll.view',
                'payroll.approve',
                'payroll.finalize',
                'payroll.export',
                'payroll.release',
                'compensation.view',
                'compensation.approve',
                'approvals.view',
                'approvals.approve',
                'approvals.reject',
                'reports.view',
                'reports.export',
            ],
            SystemRole::PayrollManager->value => [
                'dashboard.view',
                'payroll.view',
                'payroll.create',
                'payroll.calculate',
                'payroll.submit',
                'payroll.review',
                'payroll.approve',
                'payroll.export',
                'compensation.view',
                'approvals.view',
                'approvals.review',
                'approvals.approve',
                'approvals.reject',
                'reports.view',
            ],
            SystemRole::PayrollOfficer->value => [
                'dashboard.view',
                'payroll.view',
                'payroll.create',
                'payroll.calculate',
                'payroll.submit',
                'compensation.view',
                'approvals.view',
                'approvals.create',
            ],
            SystemRole::DepartmentManager->value => [
                'dashboard.view',
                'departments.view',
                'employees.view',
                'attendance.view',
                'attendance.approve',
                'leave.view',
                'leave.approve',
                'leave.reject',
                'approvals.view',
                'approvals.review',
                'approvals.approve',
                'approvals.reject',
                'approvals.delegate',
            ],
            SystemRole::TeamLeader->value => [
                'dashboard.view',
                'employees.view',
                'attendance.view',
                'attendance.approve',
                'leave.view',
                'approvals.view',
                'approvals.review',
                'approvals.approve',
                'approvals.reject',
                'approvals.delegate',
            ],
            SystemRole::Employee->value => [
                'dashboard.view',
                'employees.view',
                'attendance.view',
                'attendance.create',
                'leave.view',
                'leave.create',
                'approvals.view',
                'approvals.create',
            ],
            SystemRole::Auditor->value => array_values(array_unique([
                ...$viewPermissions,
                'reports.view',
                'audit-logs.view',
                'roles.view',
                'permissions.view',
            ])),
        ];
    }

    /**
     * @return array<string, AccessScopeType>
     */
    public static function roleScopes(): array
    {
        return [
            SystemRole::SystemAdministrator->value => AccessScopeType::AllDepartments,
            SystemRole::HrDirector->value => AccessScopeType::AllDepartments,
            SystemRole::HrManager->value => AccessScopeType::AssignedAndDescendants,
            SystemRole::HrOfficer->value => AccessScopeType::AssignedDepartments,
            SystemRole::FinanceDirector->value => AccessScopeType::AllDepartments,
            SystemRole::PayrollManager->value => AccessScopeType::AllDepartments,
            SystemRole::PayrollOfficer->value => AccessScopeType::AssignedDepartments,
            SystemRole::DepartmentManager->value => AccessScopeType::AssignedDepartments,
            SystemRole::TeamLeader->value => AccessScopeType::OwnTeam,
            SystemRole::Employee->value => AccessScopeType::OwnRecords,
            SystemRole::Auditor->value => AccessScopeType::AllDepartments,
        ];
    }

    /**
     * @return array<string, array{parent: string|null, rank: int}>
     */
    public static function roleHierarchy(): array
    {
        return [
            SystemRole::SystemAdministrator->value => ['parent' => null, 'rank' => 100],
            SystemRole::HrDirector->value => ['parent' => SystemRole::SystemAdministrator->value, 'rank' => 80],
            SystemRole::FinanceDirector->value => ['parent' => SystemRole::SystemAdministrator->value, 'rank' => 80],
            SystemRole::Auditor->value => ['parent' => SystemRole::SystemAdministrator->value, 'rank' => 70],
            SystemRole::HrManager->value => ['parent' => SystemRole::HrDirector->value, 'rank' => 60],
            SystemRole::PayrollManager->value => ['parent' => SystemRole::FinanceDirector->value, 'rank' => 60],
            SystemRole::DepartmentManager->value => ['parent' => SystemRole::SystemAdministrator->value, 'rank' => 50],
            SystemRole::HrOfficer->value => ['parent' => SystemRole::HrManager->value, 'rank' => 40],
            SystemRole::PayrollOfficer->value => ['parent' => SystemRole::PayrollManager->value, 'rank' => 40],
            SystemRole::TeamLeader->value => ['parent' => SystemRole::DepartmentManager->value, 'rank' => 30],
            SystemRole::Employee->value => ['parent' => SystemRole::TeamLeader->value, 'rank' => 10],
        ];
    }

    /**
     * @return list<string>
     */
    public static function protectedRoleNames(): array
    {
        return array_map(
            fn (SystemRole $role): string => $role->value,
            SystemRole::cases(),
        );
    }
}
