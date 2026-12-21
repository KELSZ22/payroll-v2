export type AccessControlRole = {
    id: number;
    name: string;
    is_system: boolean;
    permissions_count?: number;
    users_count?: number;
    rank?: number | null;
    permissions?: string[];
};

export type PermissionGroups = Record<string, string[]>;

export type AccessControlUser = {
    id: number;
    name: string;
    email: string;
    roles?: string[];
};

export type EffectiveAccessPreview = {
    user: {
        id: number;
        name: string;
        email: string;
    };
    roles: string[];
    permissions: string[];
    grantable_permissions: string[];
    scope: {
        type: string;
        label: string;
        department_ids: number[] | null;
        departments: Array<{ id: number; name: string; code: string }>;
    };
};

export type AccessScopeAssignment = {
    id: number;
    scope_type: string;
    scope_label: string;
    starts_at: string | null;
    ends_at: string | null;
    is_active: boolean;
    user: AccessControlUser;
    departments: Array<{ id: number; name: string; code: string }>;
};
