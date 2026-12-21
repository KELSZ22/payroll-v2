export type ApprovalRequestType =
    | 'attendance_correction'
    | 'overtime'
    | 'leave'
    | 'salary_adjustment'
    | 'employee_transfer'
    | 'payroll_run'
    | 'payroll_adjustment'
    | 'department_budget'
    | 'reimbursement';

export type ApprovalRequestStatus =
    | 'pending'
    | 'approved'
    | 'rejected'
    | 'cancelled';

export type ApprovalListItem = {
    id: number;
    title: string;
    request_type: ApprovalRequestType;
    request_type_label: string;
    status: ApprovalRequestStatus;
    amount: string | null;
    submitted_at: string | null;
    department: { id: number; name: string; code: string } | null;
    requester: { id: number; name: string } | null;
    workflow: { id: number; name: string } | null;
};

export type Paginated<T> = {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
};

export type ApprovalOption = {
    value: string;
    label: string;
};
