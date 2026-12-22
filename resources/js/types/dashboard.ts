export type DashboardRequest = {
    id: number;
    title: string;
    type: string;
    status: string;
    department: string | null;
    submitted_at: string | null;
};
export type DashboardApproval = DashboardRequest & {
    step: string | null;
    due_at: string | null;
    overdue: boolean;
};
export type DashboardPayrollRun = {
    id: number;
    name: string;
    department: string;
    status: string;
    currency: string;
    net_minor: number | null;
    period_start: string;
    period_end: string;
};
export type PayrollMonth = {
    month: string;
    label: string;
    gross_minor: number;
    deductions_minor: number;
    net_minor: number;
    runs: number;
};
export type DashboardOverview = {
    month: string;
    month_label: string;
    scope_label: string;
    personal: boolean;
    updated_at: string;
    workforce: {
        active_employees: number | null;
        active_departments: number | null;
    } | null;
    attendance: {
        entries: number;
        pending: number;
        approved: number;
        regular_minutes: number;
        overtime_minutes: number;
    } | null;
    approvals: {
        pending: number;
        overdue: number;
        items: DashboardApproval[];
    } | null;
    requests: { pending: number; recent: DashboardRequest[] } | null;
    payroll: {
        open: number;
        released: number;
        statuses: Record<string, number>;
        series: { currency: string; months: PayrollMonth[] }[];
        recent: DashboardPayrollRun[];
    } | null;
    payslips: {
        count: number;
        recent: {
            id: number;
            name: string;
            currency: string;
            net_minor: number;
            period_start: string;
            period_end: string;
        }[];
    };
    actions: {
        create_employee: boolean;
        record_attendance: boolean;
        create_payroll: boolean;
        analytics: boolean;
    };
};
