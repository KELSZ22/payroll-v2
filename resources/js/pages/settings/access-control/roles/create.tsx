import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { AccessControlNav } from '@/features/access-control/components/access-control-nav';
import { PermissionCheckboxes } from '@/features/access-control/components/permission-checkboxes';
import { store } from '@/routes/access-control/roles';
import type { PermissionGroups } from '@/types';

type Props = {
    permissionGroups: PermissionGroups;
    grantablePermissions: string[];
};

export default function CreateRole({
    permissionGroups,
    grantablePermissions,
}: Props) {
    const [permissions, setPermissions] = useState<string[]>([]);

    return (
        <>
            <Head title="Create role" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Create role"
                    description="Grant only the permissions you are authorized to delegate."
                />
                <AccessControlNav />

                <Form {...store.form()} className="space-y-6">
                    {({ errors, processing }) => (
                        <>
                            <div className="grid max-w-md gap-2">
                                <Label htmlFor="name">Role name</Label>
                                <Input id="name" name="name" required />
                                <InputError message={errors.name} />
                            </div>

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
                                onChange={setPermissions}
                            />
                            <InputError message={errors.permissions} />

                            <Button type="submit" disabled={processing}>
                                Create role
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
