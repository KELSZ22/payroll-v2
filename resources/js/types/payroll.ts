export type PayrollRun = {
    id: number;
    name: string;
    department_id: number;
    department: { id: number; name: string };
    period_start: string;
    period_end: string;
    currency: string;
    status: string;
    calculation_version: string | null;
    gross_minor: number;
    deductions_minor: number;
    net_minor: number;
    approval_request: { id: number; status: string } | null;
};
export type PayslipSnapshot = {
    version: string;
    currency: string;
    employee: {
        employee_number: string;
        first_name: string;
        last_name: string;
    };
    department: { name: string; code: string };
    period_start: string;
    period_end: string;
    days: {
        attendance_id: number;
        work_date: string;
        regular_minutes: number;
        overtime_minutes: number;
        hourly_rate_minor: number;
        overtime_multiplier_bps: number;
        compensation_rate_id: number;
    }[];
    adjustments: {
        kind: string;
        code: string;
        description: string;
        amount_minor: number;
    }[];
    totals: {
        regular_minor: number;
        overtime_minor: number;
        earnings_minor: number;
        gross_minor: number;
        deductions_minor: number;
        net_minor: number;
    };
};
