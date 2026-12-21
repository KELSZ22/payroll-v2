export type DepartmentStatus = 'active' | 'inactive' | 'archived';

export type DepartmentParentOption = {
    id: number;
    name: string;
    code: string;
    depth: number;
};

export type DepartmentTreeNode = {
    id: number;
    name: string;
    code: string;
    status: DepartmentStatus;
    depth: number;
    children_count: number;
    active_members_count: number;
    children: DepartmentTreeNode[];
};

export type DepartmentListItem = {
    id: number;
    name: string;
    code: string;
    status: DepartmentStatus;
    depth: number;
    parent: { id: number; name: string; code: string } | null;
    children_count: number;
    active_members_count: number;
    active_managers_count: number;
};

export type DepartmentFormValues = {
    id?: number;
    name: string;
    code: string;
    description: string | null;
    status: DepartmentStatus;
    requires_payroll_approval: boolean;
    parent_id: number | null;
    sort_order: number;
};
