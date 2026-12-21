import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { ApprovalsNav } from '@/features/approvals/components/approvals-nav';
import { index as approvalsIndex } from '@/routes/approvals';
import { destroy, index, store } from '@/routes/approvals/delegations';
import type { ApprovalOption } from '@/types';

type DelegationItem = {
    id: number;
    request_type: string | null;
    starts_at: string;
    ends_at: string;
    reason: string | null;
    is_active: boolean;
    delegator: { id: number; name: string };
    delegate: { id: number; name: string };
    department: { id: number; name: string } | null;
    can_revoke: boolean;
};

type Props = {
    delegations: DelegationItem[];
    users: Array<{ id: number; name: string; email: string }>;
    departments: Array<{ id: number; name: string; code: string }>;
    requestTypes: ApprovalOption[];
    can: { create: boolean };
};

export default function ApprovalDelegations({
    delegations,
    users,
    departments,
    requestTypes,
    can,
}: Props) {
    const [delegateId, setDelegateId] = useState(users[0]?.id.toString() ?? '');
    const [requestType, setRequestType] = useState('any');
    const [departmentId, setDepartmentId] = useState('any');

    return (
        <>
            <Head title="Approval delegations" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Approval delegations"
                    description="Temporarily assign approval authority with a start and end date."
                />
                <ApprovalsNav />

                {can.create && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Create delegation</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Form
                                {...store.form()}
                                className="grid max-w-xl gap-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <input
                                            type="hidden"
                                            name="delegate_id"
                                            value={delegateId}
                                        />
                                        <input
                                            type="hidden"
                                            name="request_type"
                                            value={
                                                requestType === 'any'
                                                    ? ''
                                                    : requestType
                                            }
                                        />
                                        <input
                                            type="hidden"
                                            name="department_id"
                                            value={
                                                departmentId === 'any'
                                                    ? ''
                                                    : departmentId
                                            }
                                        />
                                        <div className="grid gap-2">
                                            <Label>Delegate</Label>
                                            <Select
                                                value={delegateId}
                                                onValueChange={setDelegateId}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue />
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
                                            <InputError
                                                message={errors.delegate_id}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label>Request type</Label>
                                            <Select
                                                value={requestType}
                                                onValueChange={setRequestType}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="any">
                                                        Any request type
                                                    </SelectItem>
                                                    {requestTypes.map(
                                                        (type) => (
                                                            <SelectItem
                                                                key={type.value}
                                                                value={
                                                                    type.value
                                                                }
                                                            >
                                                                {type.label}
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                        <div className="grid gap-2">
                                            <Label>Department</Label>
                                            <Select
                                                value={departmentId}
                                                onValueChange={setDepartmentId}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="any">
                                                        Any department
                                                    </SelectItem>
                                                    {departments.map(
                                                        (department) => (
                                                            <SelectItem
                                                                key={
                                                                    department.id
                                                                }
                                                                value={department.id.toString()}
                                                            >
                                                                {
                                                                    department.name
                                                                }
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="starts_at">
                                                Starts at
                                            </Label>
                                            <Input
                                                id="starts_at"
                                                name="starts_at"
                                                type="datetime-local"
                                                required
                                            />
                                            <InputError
                                                message={errors.starts_at}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="ends_at">
                                                Ends at
                                            </Label>
                                            <Input
                                                id="ends_at"
                                                name="ends_at"
                                                type="datetime-local"
                                                required
                                            />
                                            <InputError
                                                message={errors.ends_at}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="reason">
                                                Reason
                                            </Label>
                                            <Input id="reason" name="reason" />
                                        </div>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Save delegation
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Current delegations</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {delegations.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No delegations have been recorded.
                            </p>
                        ) : (
                            delegations.map((delegation) => (
                                <div
                                    key={delegation.id}
                                    className="flex items-center justify-between gap-3 border-b pb-3 last:border-0"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {delegation.delegator.name} →{' '}
                                            {delegation.delegate.name}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {delegation.starts_at} to{' '}
                                            {delegation.ends_at}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Badge variant="outline">
                                            {delegation.is_active
                                                ? 'Active'
                                                : 'Inactive'}
                                        </Badge>
                                        {delegation.can_revoke && (
                                            <Form
                                                {...destroy.form(delegation.id)}
                                            >
                                                {({ processing }) => (
                                                    <Button
                                                        type="submit"
                                                        variant="outline"
                                                        size="sm"
                                                        disabled={processing}
                                                    >
                                                        Revoke
                                                    </Button>
                                                )}
                                            </Form>
                                        )}
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

ApprovalDelegations.layout = {
    breadcrumbs: [
        {
            title: 'Approvals',
            href: approvalsIndex(),
        },
        {
            title: 'Delegations',
            href: index(),
        },
    ],
};
