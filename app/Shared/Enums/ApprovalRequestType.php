<?php

namespace App\Shared\Enums;

enum ApprovalRequestType: string
{
    case AttendanceCorrection = 'attendance_correction';
    case Overtime = 'overtime';
    case Leave = 'leave';
    case SalaryAdjustment = 'salary_adjustment';
    case EmployeeTransfer = 'employee_transfer';
    case PayrollRun = 'payroll_run';
    case PayrollAdjustment = 'payroll_adjustment';
    case DepartmentBudget = 'department_budget';
    case Reimbursement = 'reimbursement';

    public function label(): string
    {
        return match ($this) {
            self::AttendanceCorrection => 'Attendance correction',
            self::Overtime => 'Overtime request',
            self::Leave => 'Leave request',
            self::SalaryAdjustment => 'Salary adjustment',
            self::EmployeeTransfer => 'Employee transfer',
            self::PayrollRun => 'Payroll run',
            self::PayrollAdjustment => 'Payroll adjustment',
            self::DepartmentBudget => 'Department budget request',
            self::Reimbursement => 'Employee reimbursement',
        };
    }
}
