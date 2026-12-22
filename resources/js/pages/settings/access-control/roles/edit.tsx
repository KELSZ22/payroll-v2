import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { AccessControlNav } from '@/features/access-control/components/access-control-nav';
import { PermissionCheckboxes } from '@/features/access-control/components/permission-checkboxes';
import { destroy, update } from '@/routes/access-control/roles';
import { sync } from '@/routes/access-control/roles/permissions';
import type { AccessControlRole, PermissionGroups } from '@/types';

type Props = {
    role: AccessControlRole & { permissions: string[] };
    permissionGroups: PermissionGroups;
    grantablePermissions: string[];
    can: {
        update: boolean;
        delete: boolean;
        assignPermissions: boolean;
    };
};

export default function EditRole({
    role,
    permissionGroups,
    grantablePermissions,
    can,
}: Props) {
    const [permissions, setPermissions] = useState<string[]>(role.permissions);

    return (
        <>
            <Head title={role.name} />
            <div className="workspace-page">
                <div className="flex items-center gap-2">
                    <Heading
                        title={role.name}
                        description="Update the role name and permission grants."
                    />
                    {role.is_system && (
                        <Badge variant="secondary">System</Badge>
                    )}
                </div>
                <AccessControlNav />

                {can.update && (
                    <Form
                        {...update.form(role.id)}
                        className="max-w-md space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Role name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={role.name}
                                        required
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <Button type="submit" disabled={processing}>
                                    Save name
                                </Button>
                            </>
                        )}
                    </Form>
                )}

                <Form {...sync.form(role.id)} className="space-y-4">
                    {({ errors, processing }) => (
                        <>
                            {permissions.map((permission) => (
                                <input
                                    key={permission}
                                    type="hidden"
                                    name="permissions[]"
                                    value={permission}
                                />
                            ))}
                            <PermissionCheckboxes
                                permissionGroups={permissionGroups}
                                selected={permissions}
                                grantablePermissions={grantablePermissions}
                                disabled={!can.assignPermissions}
                                onChange={setPermissions}
                            />
                            <InputError message={errors.permissions} />
                            {can.assignPermissions && (
                                <Button type="submit" disabled={processing}>
                                    Save permissions
                                </Button>
                            )}
                        </>
                    )}
                </Form>

                {can.delete && (
                    <Button
                        variant="destructive"
                        onClick={() =>
                            router.delete(destroy.url(role.id), {
                                preserveScroll: true,
                            })
                        }
                    >
                        Delete role
                    </Button>
                )}
            </div>
        </>
    );
}
