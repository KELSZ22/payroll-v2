import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { AccessControlNav } from '@/features/access-control/components/access-control-nav';
import { edit } from '@/routes/access-control/roles';
import type { AccessControlRole, PermissionGroups } from '@/types';

type Props = {
    permissionGroups: PermissionGroups;
    roles: Array<AccessControlRole & { permissions: string[] }>;
    canAssign: boolean;
};

export default function PermissionMatrix({
    permissionGroups,
    roles,
    canAssign,
}: Props) {
    return (
        <>
            <Head title="Permission matrix" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Permission matrix"
                    description="Review which roles currently hold each permission."
                />
                <AccessControlNav />

                <div className="overflow-x-auto rounded-xl border">
                    <table className="min-w-full text-left text-sm">
                        <thead className="bg-muted/50">
                            <tr>
                                <th className="px-3 py-2 font-medium">
                                    Permission
                                </th>
                                {roles.map((role) => (
                                    <th
                                        key={role.id}
                                        className="px-3 py-2 font-medium"
                                    >
                                        {canAssign ? (
                                            <Link
                                                href={edit(role.id)}
                                                className="underline-offset-4 hover:underline"
                                            >
                                                {role.name}
                                            </Link>
                                        ) : (
                                            role.name
                                        )}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {Object.entries(permissionGroups).flatMap(
                                ([group, permissions]) =>
                                    permissions.map((permission) => (
                                        <tr
                                            key={permission}
                                            className="border-t"
                                        >
                                            <td className="px-3 py-2">
                                                <div className="flex items-center gap-2">
                                                    <span>{permission}</span>
                                                    <Badge variant="outline">
                                                        {group}
                                                    </Badge>
                                                </div>
                                            </td>
                                            {roles.map((role) => (
                                                <td
                                                    key={`${role.id}-${permission}`}
                                                    className="px-3 py-2"
                                                >
                                                    {role.permissions.includes(
                                                        permission,
                                                    )
                                                        ? 'Yes'
                                                        : '—'}
                                                </td>
                                            ))}
                                        </tr>
                                    )),
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}
