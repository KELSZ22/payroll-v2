<?php

namespace App\Shared\Enums;

enum SystemRole: string
{
    case SystemAdministrator = 'System Administrator';
    case HrDirector = 'HR Director';
    case HrManager = 'HR Manager';
    case HrOfficer = 'HR Officer';
    case FinanceDirector = 'Finance Director';
    case PayrollManager = 'Payroll Manager';
    case PayrollOfficer = 'Payroll Officer';
    case DepartmentManager = 'Department Manager';
    case TeamLeader = 'Team Leader';
    case Employee = 'Employee';
    case Auditor = 'Auditor';

    public function isProtected(): bool
    {
        return true;
    }
}
