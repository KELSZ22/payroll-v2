import { Form, Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { AccessControlNav } from '@/features/access-control/components/access-control-nav';
import { index, update } from '@/routes/access-control/assignments';
import type {
    AccessControlRole,
    AccessControlUser,
    EffectiveAccessPreview,
} from '@/types';

type Props = {
    users: AccessControlUser[];
    roles: AccessControlRole[];
    selectedUser: EffectiveAccessPreview | null;
};

export default function Assignments({ users, roles, selectedUser }: Props) {
    const [selectedRoles, setSelectedRoles] = useState<string[]>(
        selectedUser?.roles ?? [],
    );

    useEffect(() => {
        setSelectedRoles(selectedUser?.roles ?? []);
    }, [selectedUser]);

    return (
        <>
            <Head title="Role assignments" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Role assignments"
                    description="Assign roles without granting authority beyond your own."
                />
                <AccessControlNav />

                <div className="grid gap-6 lg:grid-cols-[280px_1fr]">
                    <div className="space-y-2">
                        {users.map((user) => (
                            <button
                                key={user.id}
                                type="button"
                                onClick={() =>
                                    router.get(
                                        index.url({
                                            query: { user_id: user.id },
                                        }),
                                    )
                                }
                                className="w-full rounded-lg border px-3 py-2 text-left text-sm hover:bg-muted"
                            >
                                <p className="font-medium">{user.name}</p>
                                <p className="text-muted-foreground">
                                    {user.email}
                                </p>
                            </button>
                        ))}
                    </div>

                    {selectedUser ? (
                        <div className="space-y-6">
                            <div>
                                <h2 className="text-lg font-medium">
                                    {selectedUser.user.name}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    {selectedUser.user.email}
                                </p>
                            </div>

                            <Form
                                {...update.form(selectedUser.user.id)}
                                className="space-y-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        {selectedRoles.map((role) => (
                                            <input
                                                key={role}
                                                type="hidden"
                                                name="roles[]"
                                                value={role}
                                            />
                                        ))}
                                        <div className="grid gap-2">
                                            {roles.map((role) => (
                                                <label
                                                    key={role.id}
                                                    className="flex items-center gap-2 text-sm"
                                                >
                                                    <Checkbox
                                                        checked={selectedRoles.includes(
                                                            role.name,
                                                        )}
                                                        onCheckedChange={(
                                                            value,
                                                        ) => {
                                                            setSelectedRoles(
                                                                (current) =>
                                                                    value ===
                                                                    true
                                                                        ? [
                                                                              ...current,
                                                                              role.name,
                                                                          ]
                                                                        : current.filter(
                                                                              (
                                                                                  item,
                                                                              ) =>
                                                                                  item !==
                                                                                  role.name,
                                                                          ),
                                                            );
                                                        }}
                                                    />
                                                    <Label className="font-normal">
                                                        {role.name}
                                                    </Label>
                                                </label>
                                            ))}
                                        </div>
                                        <InputError message={errors.roles} />
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Save roles
                                        </Button>
                                    </>
                                )}
                            </Form>

                            <div className="space-y-2">
                                <p className="text-sm font-medium">
                                    Effective permissions
                                </p>
                                <div className="flex flex-wrap gap-2">
                                    {selectedUser.permissions.map(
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
                        </div>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Select a user to manage role assignments.
                        </p>
                    )}
                </div>
            </div>
        </>
    );
}
