import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { AccessControlNav } from '@/features/access-control/components/access-control-nav';
import { create, edit, index } from '@/routes/access-control/roles';
import type { AccessControlRole } from '@/types';

type Props = {
    roles: AccessControlRole[];
    can: {
        create: boolean;
    };
};

export default function RolesIndex({ roles, can }: Props) {
    return (
        <>
            <Head title="Roles" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Roles"
                        description="Create roles and review protected system roles."
                    />
                    {can.create && (
                        <Button asChild>
                            <Link href={create()}>Create role</Link>
                        </Button>
                    )}
                </div>
                <AccessControlNav />

                {roles.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No roles have been created yet.
                    </p>
                ) : (
                    <div className="grid gap-3">
                        {roles.map((role) => (
                            <Card key={role.id}>
                                <CardContent className="flex items-center justify-between gap-4 py-4">
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <p className="font-medium">
                                                {role.name}
                                            </p>
                                            {role.is_system && (
                                                <Badge variant="secondary">
                                                    System
                                                </Badge>
                                            )}
                                        </div>
                                        <p className="text-sm text-muted-foreground">
                                            {role.permissions_count} permissions
                                            · {role.users_count} users
                                        </p>
                                    </div>
                                    <Button variant="outline" asChild>
                                        <Link href={edit(role.id)}>Open</Link>
                                    </Button>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

RolesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Roles',
            href: index(),
        },
    ],
};
