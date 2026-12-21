<?php

namespace App\Shared\Enums;

enum ApprovalApproverType: string
{
    case User = 'user';
    case Role = 'role';
    case DepartmentManager = 'department_manager';
    case DepartmentSupervisor = 'department_supervisor';

    public function label(): string
    {
        return match ($this) {
            self::User => 'Specific user',
            self::Role => 'Role',
            self::DepartmentManager => 'Department manager',
            self::DepartmentSupervisor => 'Department supervisor',
        };
    }
}
