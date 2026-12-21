import { usePage } from '@inertiajs/react';
import type { Auth } from '@/types';

type PageProps = {
    auth: Auth;
};

export function usePermissions() {
    const { auth } = usePage<PageProps>().props;

    const can = (permission: string): boolean =>
        auth.permissions.includes(permission);

    const canAny = (permissions: string[]): boolean =>
        permissions.some((permission) => can(permission));

    return { can, canAny, permissions: auth.permissions, roles: auth.roles };
}
