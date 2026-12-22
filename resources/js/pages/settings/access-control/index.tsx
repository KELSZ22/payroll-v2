import { Head, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { AccessControlNav } from '@/features/access-control/components/access-control-nav';
import { index as accessControlIndex } from '@/routes/access-control';
import type { AccessControlUser, EffectiveAccessPreview } from '@/types';

type HistoryItem = {
    id: number;
    action: string;
    actor: string | null;
    created_at: string | null;
};

type Props = {
    stats: {
        roles: number;
        permissions: number;
        assignments: number;
        users: number;
    };
    users: AccessControlUser[];
    preview: EffectiveAccessPreview | null;
    history: HistoryItem[];
};

export default function AccessControlIndex({
    stats,
    users,
    preview,
    history,
}: Props) {
    return (
        <>
            <Head title="Access control" />
            <div className="workspace-page">
                <Heading
                    title="Access control"
                    description="Manage roles, permissions, assignments, and department scopes."
                />
                <AccessControlNav />

                <div className="grid gap-4 md:grid-cols-4">
                    {Object.entries(stats).map(([label, value]) => (
                        <Card key={label}>
                            <CardHeader>
                                <CardTitle className="text-sm capitalize">
                                    {label}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="text-2xl font-semibold">
                                {value}
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Effective permission preview</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="space-y-2">
                                <Label htmlFor="preview-user">User</Label>
                                <Select
                                    value={preview?.user.id.toString()}
                                    onValueChange={(value) =>
                                        router.get(
                                            accessControlIndex.url({
                                                query: { user_id: value },
                                            }),
                                        )
                                    }
                                >
                                    <SelectTrigger id="preview-user">
                                        <SelectValue placeholder="Select a user" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {users.map((user) => (
                                            <SelectItem
                                                key={user.id}
                                                value={user.id.toString()}
                                            >
                                                {user.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            {preview ? (
                                <div className="space-y-3 text-sm">
                                    <p>
                                        <span className="text-muted-foreground">
                                            Roles:{' '}
                                        </span>
                                        {preview.roles.join(', ') || 'None'}
                                    </p>
                                    <p>
                                        <span className="text-muted-foreground">
                                            Scope:{' '}
                                        </span>
                                        {preview.scope.label}
                                    </p>
                                    <div className="flex flex-wrap gap-2">
                                        {preview.permissions.map(
                                            (permission) => (
                                                <Badge
                                                    key={permission}
                                                    variant="secondary"
                                                >
                                                    {permission}
                                                </Badge>
                                            ),
                                        )}
                                    </div>
                                </div>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    Select a user to preview effective access.
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Change history</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {history.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No access-control changes have been recorded
                                    yet.
                                </p>
                            ) : (
                                <ul className="space-y-3 text-sm">
                                    {history.map((item) => (
                                        <li
                                            key={item.id}
                                            className="border-b pb-3 last:border-0"
                                        >
                                            <p className="font-medium">
                                                {item.action}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {item.actor ?? 'System'} ·{' '}
                                                {item.created_at}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

AccessControlIndex.layout = {
    breadcrumbs: [
        {
            title: 'Access control',
            href: accessControlIndex(),
        },
    ],
};
