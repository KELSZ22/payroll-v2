import { Form, Head, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { AccessControlNav } from '@/features/access-control/components/access-control-nav';
import { destroy, store } from '@/routes/access-control/scopes';
import type { AccessControlUser, AccessScopeAssignment } from '@/types';

type ScopeTypeOption = {
    value: string;
    label: string;
    requires_departments: boolean;
};

type DepartmentOption = {
    id: number;
    name: string;
    code: string;
    depth: number;
};

type Props = {
    assignments: AccessScopeAssignment[];
    users: AccessControlUser[];
    departments: DepartmentOption[];
    scopeTypes: ScopeTypeOption[];
    canManage: boolean;
};

export default function Scopes({
    assignments,
    users,
    departments,
    scopeTypes,
    canManage,
}: Props) {
    const [userId, setUserId] = useState(users[0]?.id.toString() ?? '');
    const [scopeType, setScopeType] = useState(
        scopeTypes[0]?.value ?? 'own_records',
    );
    const [departmentIds, setDepartmentIds] = useState<number[]>([]);

    const requiresDepartments = useMemo(
        () =>
            scopeTypes.find((type) => type.value === scopeType)
                ?.requires_departments ?? false,
        [scopeType, scopeTypes],
    );

    return (
        <>
            <Head title="Access scopes" />
            <div className="workspace-page">
                <Heading
                    title="Access scopes"
                    description="Limit role permissions to authorized departments and records."
                />
                <AccessControlNav />

                {canManage && (
                    <Form
                        {...store.form()}
                        className="space-y-4 rounded-xl border p-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="user_id"
                                    value={userId}
                                />
                                <input
                                    type="hidden"
                                    name="scope_type"
                                    value={scopeType}
                                />
                                {departmentIds.map((id) => (
                                    <input
                                        key={id}
                                        type="hidden"
                                        name="department_ids[]"
                                        value={id}
                                    />
                                ))}

                                <div className="grid gap-4 md:grid-cols-2">
                                    <div className="space-y-2">
                                        <Label>User</Label>
                                        <Select
                                            value={userId}
                                            onValueChange={setUserId}
                                        >
                                            <SelectTrigger>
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
                                        <InputError message={errors.user_id} />
                                    </div>
                                    <div className="space-y-2">
                                        <Label>Scope</Label>
                                        <Select
                                            value={scopeType}
                                            onValueChange={setScopeType}
                                        >
                                            <SelectTrigger>
                                                <SelectValue placeholder="Select a scope" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {scopeTypes.map((type) => (
                                                    <SelectItem
                                                        key={type.value}
                                                        value={type.value}
                                                    >
                                                        {type.label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError
                                            message={errors.scope_type}
                                        />
                                    </div>
                                </div>

                                {requiresDepartments && (
                                    <div className="grid gap-2 md:grid-cols-2">
                                        {departments.map((department) => (
                                            <label
                                                key={department.id}
                                                className="flex items-center gap-2 text-sm"
                                                style={{
                                                    paddingLeft:
                                                        department.depth * 12,
                                                }}
                                            >
                                                <Checkbox
                                                    checked={departmentIds.includes(
                                                        department.id,
                                                    )}
                                                    onCheckedChange={(
                                                        value,
                                                    ) => {
                                                        setDepartmentIds(
                                                            (current) =>
                                                                value === true
                                                                    ? [
                                                                          ...current,
                                                                          department.id,
                                                                      ]
                                                                    : current.filter(
                                                                          (
                                                                              id,
                                                                          ) =>
                                                                              id !==
                                                                              department.id,
                                                                      ),
                                                        );
                                                    }}
                                                />
                                                <span>
                                                    {department.name} (
                                                    {department.code})
                                                </span>
                                            </label>
                                        ))}
                                    </div>
                                )}
                                <InputError message={errors.department_ids} />

                                <Button type="submit" disabled={processing}>
                                    Save scope
                                </Button>
                            </>
                        )}
                    </Form>
                )}

                {assignments.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No access scopes have been assigned yet.
                    </p>
                ) : (
                    <div className="space-y-3">
                        {assignments.map((assignment) => (
                            <div
                                key={assignment.id}
                                className="flex flex-wrap items-start justify-between gap-4 rounded-xl border p-4"
                            >
                                <div className="space-y-2">
                                    <p className="font-medium">
                                        {assignment.user.name}
                                    </p>
                                    <div className="flex flex-wrap gap-2">
                                        <Badge variant="secondary">
                                            {assignment.scope_label}
                                        </Badge>
                                        {!assignment.is_active && (
                                            <Badge variant="outline">
                                                Inactive
                                            </Badge>
                                        )}
                                    </div>
                                    {assignment.departments.length > 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            {assignment.departments
                                                .map(
                                                    (department) =>
                                                        department.name,
                                                )
                                                .join(', ')}
                                        </p>
                                    )}
                                </div>
                                {canManage && (
                                    <Button
                                        variant="outline"
                                        onClick={() =>
                                            router.delete(
                                                destroy.url(assignment.id),
                                            )
                                        }
                                    >
                                        Remove
                                    </Button>
                                )}
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}
