import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { store as storeBudget } from '@/routes/departments/budgets';
import {
    destroy as removeManager,
    store as storeManager,
} from '@/routes/departments/managers';
import {
    destroy as endMembership,
    store as storeMember,
} from '@/routes/departments/members';
import { store as transferMember } from '@/routes/departments/transfers';
import {
    archive as archiveDepartment,
    edit,
    index,
    restore as restoreDepartment,
    show,
} from '@/routes/departments';
import type { DepartmentParentOption } from '@/types';

type Option = { value: string; label: string };

type DepartmentShow = {
    id: number;
    name: string;
    code: string;
    description: string | null;
    status: string;
    requires_payroll_approval: boolean;
    depth: number;
    parent: { id: number; name: string; code: string } | null;
    children: Array<{ id: number; name: string; code: string; status: string }>;
    managers: Array<{
        id: number;
        role: string;
        is_primary: boolean;
        starts_on: string;
        ends_on: string | null;
        user: { id: number; name: string; email: string };
    }>;
    members: Array<{
        id: number;
        assignment_type: string;
        starts_on: string;
        ends_on: string | null;
        employee: {
            id: number;
            name: string;
            employee_number: string;
            email: string;
        };
    }>;
    budgets: Array<{
        id: number;
        fiscal_year: number;
        amount: string;
        labor_cost_allocation: string;
        notes: string | null;
    }>;
    transfers: Array<{
        id: number;
        effective_on: string;
        assignment_type: string;
        reason: string | null;
        employee: { id: number; name: string };
        from: { id: number; name: string };
        to: { id: number; name: string };
    }>;
};

type Props = {
    department: DepartmentShow;
    users: Array<{ id: number; name: string; email: string }>;
    employees: Array<{ id: number; name: string; employee_number: string }>;
    destinationDepartments: DepartmentParentOption[];
    managerRoles: Option[];
    assignmentTypes: Option[];
    can: {
        update: boolean;
        archive: boolean;
        restore: boolean;
        manageMembers: boolean;
        manageManagers: boolean;
        manageBudgets: boolean;
    };
};

export default function ShowDepartment({
    department,
    users,
    employees,
    destinationDepartments,
    managerRoles,
    assignmentTypes,
    can,
}: Props) {
    const [managerUserId, setManagerUserId] = useState(
        users[0]?.id.toString() ?? '',
    );
    const [managerRole, setManagerRole] = useState(
        managerRoles[0]?.value ?? 'manager',
    );
    const [managerPrimary, setManagerPrimary] = useState(false);
    const [employeeId, setEmployeeId] = useState(
        employees[0]?.id.toString() ?? '',
    );
    const [assignmentType, setAssignmentType] = useState(
        assignmentTypes[0]?.value ?? 'primary',
    );
    const [transferEmployeeId, setTransferEmployeeId] = useState(
        department.members
            .find((member) => member.ends_on === null)
            ?.employee.id.toString() ?? '',
    );
    const [destinationId, setDestinationId] = useState(
        destinationDepartments
            .find((item) => item.id !== department.id)
            ?.id.toString() ?? '',
    );

    const activeMembers = department.members.filter(
        (member) => member.ends_on === null,
    );
    const today = new Date().toISOString().slice(0, 10);

    return (
        <>
            <Head title={department.name} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-2">
                        <Heading
                            title={department.name}
                            description={
                                department.description ??
                                'Department details, managers, members, and budget.'
                            }
                        />
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline">{department.code}</Badge>
                            <Badge variant="secondary" className="capitalize">
                                {department.status}
                            </Badge>
                            {department.requires_payroll_approval && (
                                <Badge variant="outline">
                                    Payroll approval required
                                </Badge>
                            )}
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {can.update && (
                            <Button variant="outline" asChild>
                                <Link href={edit(department.id)}>Edit</Link>
                            </Button>
                        )}
                        {can.archive && (
                            <Button
                                variant="destructive"
                                onClick={() =>
                                    router.post(
                                        archiveDepartment.url(department.id),
                                    )
                                }
                            >
                                Archive
                            </Button>
                        )}
                        {can.restore && (
                            <Button
                                onClick={() =>
                                    router.delete(
                                        restoreDepartment.url(department.id),
                                    )
                                }
                            >
                                Restore
                            </Button>
                        )}
                    </div>
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Placement</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            <p>
                                Parent:{' '}
                                {department.parent ? (
                                    <Link
                                        href={show(department.parent.id)}
                                        className="underline"
                                    >
                                        {department.parent.name}
                                    </Link>
                                ) : (
                                    'Company root'
                                )}
                            </p>
                            <p>Depth: {department.depth}</p>
                            <div className="space-y-1">
                                <p className="text-muted-foreground">
                                    Child departments
                                </p>
                                {department.children.length === 0 ? (
                                    <p>None</p>
                                ) : (
                                    department.children.map((child) => (
                                        <Link
                                            key={child.id}
                                            href={show(child.id)}
                                            className="block underline"
                                        >
                                            {child.name} ({child.code})
                                        </Link>
                                    ))
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Managers and supervisors</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {department.managers.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No managers have been assigned.
                                </p>
                            ) : (
                                department.managers.map((manager) => (
                                    <div
                                        key={manager.id}
                                        className="flex items-start justify-between gap-3 border-b pb-3 last:border-0"
                                    >
                                        <div className="text-sm">
                                            <p className="font-medium">
                                                {manager.user.name}
                                            </p>
                                            <p className="text-muted-foreground capitalize">
                                                {manager.role}
                                                {manager.is_primary
                                                    ? ' · Primary'
                                                    : ''}
                                                {manager.ends_on
                                                    ? ` · Ended ${manager.ends_on}`
                                                    : ''}
                                            </p>
                                        </div>
                                        {can.manageManagers &&
                                            manager.ends_on === null && (
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        router.delete(
                                                            removeManager.url({
                                                                department:
                                                                    department.id,
                                                                manager:
                                                                    manager.id,
                                                            }),
                                                        )
                                                    }
                                                >
                                                    End
                                                </Button>
                                            )}
                                    </div>
                                ))
                            )}

                            {can.manageManagers && (
                                <Form
                                    {...storeManager.form(department.id)}
                                    className="space-y-3 rounded-lg border p-3"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value={managerUserId}
                                            />
                                            <input
                                                type="hidden"
                                                name="role"
                                                value={managerRole}
                                            />
                                            <input
                                                type="hidden"
                                                name="is_primary"
                                                value={
                                                    managerPrimary ? '1' : '0'
                                                }
                                            />
                                            <div className="grid gap-2">
                                                <Label>User</Label>
                                                <Select
                                                    value={managerUserId}
                                                    onValueChange={
                                                        setManagerUserId
                                                    }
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
                                                <InputError
                                                    message={errors.user_id}
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>Role</Label>
                                                <Select
                                                    value={managerRole}
                                                    onValueChange={
                                                        setManagerRole
                                                    }
                                                >
                                                    <SelectTrigger>
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {managerRoles.map(
                                                            (role) => (
                                                                <SelectItem
                                                                    key={
                                                                        role.value
                                                                    }
                                                                    value={
                                                                        role.value
                                                                    }
                                                                >
                                                                    {role.label}
                                                                </SelectItem>
                                                            ),
                                                        )}
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="manager_starts_on">
                                                    Starts on
                                                </Label>
                                                <Input
                                                    id="manager_starts_on"
                                                    type="date"
                                                    name="starts_on"
                                                    defaultValue={today}
                                                    required
                                                />
                                            </div>
                                            <label className="flex items-center gap-2 text-sm">
                                                <Checkbox
                                                    checked={managerPrimary}
                                                    onCheckedChange={(
                                                        checked,
                                                    ) =>
                                                        setManagerPrimary(
                                                            checked === true,
                                                        )
                                                    }
                                                />
                                                Primary manager
                                            </label>
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                Assign
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            )}
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Members</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {department.members.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No employees are assigned to this
                                    department.
                                </p>
                            ) : (
                                department.members.map((member) => (
                                    <div
                                        key={member.id}
                                        className="flex items-start justify-between gap-3 border-b pb-3 last:border-0"
                                    >
                                        <div className="text-sm">
                                            <p className="font-medium">
                                                {member.employee.name}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {
                                                    member.employee
                                                        .employee_number
                                                }{' '}
                                                · {member.assignment_type}
                                                {member.ends_on
                                                    ? ` · Ended ${member.ends_on}`
                                                    : ''}
                                            </p>
                                        </div>
                                        {can.manageMembers &&
                                            member.ends_on === null && (
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        router.delete(
                                                            endMembership.url({
                                                                department:
                                                                    department.id,
                                                                assignment:
                                                                    member.id,
                                                            }),
                                                        )
                                                    }
                                                >
                                                    End
                                                </Button>
                                            )}
                                    </div>
                                ))
                            )}

                            {can.manageMembers && (
                                <Form
                                    {...storeMember.form(department.id)}
                                    className="space-y-3 rounded-lg border p-3"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <input
                                                type="hidden"
                                                name="employee_id"
                                                value={employeeId}
                                            />
                                            <input
                                                type="hidden"
                                                name="assignment_type"
                                                value={assignmentType}
                                            />
                                            <div className="grid gap-2">
                                                <Label>Employee</Label>
                                                <Select
                                                    value={employeeId}
                                                    onValueChange={
                                                        setEmployeeId
                                                    }
                                                >
                                                    <SelectTrigger>
                                                        <SelectValue placeholder="Select an employee" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {employees.map(
                                                            (employee) => (
                                                                <SelectItem
                                                                    key={
                                                                        employee.id
                                                                    }
                                                                    value={employee.id.toString()}
                                                                >
                                                                    {
                                                                        employee.name
                                                                    }{' '}
                                                                    (
                                                                    {
                                                                        employee.employee_number
                                                                    }
                                                                    )
                                                                </SelectItem>
                                                            ),
                                                        )}
                                                    </SelectContent>
                                                </Select>
                                                <InputError
                                                    message={errors.employee_id}
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>Assignment</Label>
                                                <Select
                                                    value={assignmentType}
                                                    onValueChange={
                                                        setAssignmentType
                                                    }
                                                >
                                                    <SelectTrigger>
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {assignmentTypes.map(
                                                            (type) => (
                                                                <SelectItem
                                                                    key={
                                                                        type.value
                                                                    }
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
                                                <InputError
                                                    message={
                                                        errors.assignment_type
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="member_starts_on">
                                                    Starts on
                                                </Label>
                                                <Input
                                                    id="member_starts_on"
                                                    type="date"
                                                    name="starts_on"
                                                    defaultValue={today}
                                                    required
                                                />
                                            </div>
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                Assign member
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Transfers and budget</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-6">
                            {can.manageMembers && activeMembers.length > 0 && (
                                <Form
                                    {...transferMember.form(department.id)}
                                    className="space-y-3 rounded-lg border p-3"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <input
                                                type="hidden"
                                                name="employee_id"
                                                value={transferEmployeeId}
                                            />
                                            <input
                                                type="hidden"
                                                name="to_department_id"
                                                value={destinationId}
                                            />
                                            <div className="grid gap-2">
                                                <Label>Transfer employee</Label>
                                                <Select
                                                    value={transferEmployeeId}
                                                    onValueChange={
                                                        setTransferEmployeeId
                                                    }
                                                >
                                                    <SelectTrigger>
                                                        <SelectValue placeholder="Select a member" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {activeMembers.map(
                                                            (member) => (
                                                                <SelectItem
                                                                    key={
                                                                        member
                                                                            .employee
                                                                            .id
                                                                    }
                                                                    value={member.employee.id.toString()}
                                                                >
                                                                    {
                                                                        member
                                                                            .employee
                                                                            .name
                                                                    }
                                                                </SelectItem>
                                                            ),
                                                        )}
                                                    </SelectContent>
                                                </Select>
                                                <InputError
                                                    message={errors.employee_id}
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label>Destination</Label>
                                                <Select
                                                    value={destinationId}
                                                    onValueChange={
                                                        setDestinationId
                                                    }
                                                >
                                                    <SelectTrigger>
                                                        <SelectValue placeholder="Select a department" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {destinationDepartments
                                                            .filter(
                                                                (item) =>
                                                                    item.id !==
                                                                    department.id,
                                                            )
                                                            .map((item) => (
                                                                <SelectItem
                                                                    key={
                                                                        item.id
                                                                    }
                                                                    value={item.id.toString()}
                                                                >
                                                                    {item.name}
                                                                </SelectItem>
                                                            ))}
                                                    </SelectContent>
                                                </Select>
                                                <InputError
                                                    message={
                                                        errors.to_department_id
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="effective_on">
                                                    Effective on
                                                </Label>
                                                <Input
                                                    id="effective_on"
                                                    type="date"
                                                    name="effective_on"
                                                    defaultValue={today}
                                                    required
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="reason">
                                                    Reason
                                                </Label>
                                                <Input
                                                    id="reason"
                                                    name="reason"
                                                />
                                            </div>
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                Transfer
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            )}

                            <div className="space-y-2 text-sm">
                                <p className="font-medium">Transfer history</p>
                                {department.transfers.length === 0 ? (
                                    <p className="text-muted-foreground">
                                        No transfers have been recorded.
                                    </p>
                                ) : (
                                    department.transfers.map((transfer) => (
                                        <p key={transfer.id}>
                                            {transfer.employee.name}:{' '}
                                            {transfer.from.name} →{' '}
                                            {transfer.to.name} on{' '}
                                            {transfer.effective_on}
                                        </p>
                                    ))
                                )}
                            </div>

                            <div className="space-y-3">
                                <p className="text-sm font-medium">Budgets</p>
                                {department.budgets.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        No budgets have been recorded.
                                    </p>
                                ) : (
                                    department.budgets.map((budget) => (
                                        <p key={budget.id} className="text-sm">
                                            FY {budget.fiscal_year}:{' '}
                                            {budget.amount} · Labor{' '}
                                            {budget.labor_cost_allocation}
                                        </p>
                                    ))
                                )}
                                {can.manageBudgets && (
                                    <Form
                                        {...storeBudget.form(department.id)}
                                        className="space-y-3 rounded-lg border p-3"
                                    >
                                        {({ errors, processing }) => (
                                            <>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="fiscal_year">
                                                        Fiscal year
                                                    </Label>
                                                    <Input
                                                        id="fiscal_year"
                                                        name="fiscal_year"
                                                        type="number"
                                                        defaultValue={new Date().getFullYear()}
                                                        required
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.fiscal_year
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="amount">
                                                        Amount
                                                    </Label>
                                                    <Input
                                                        id="amount"
                                                        name="amount"
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        required
                                                    />
                                                    <InputError
                                                        message={errors.amount}
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="labor_cost_allocation">
                                                        Labor cost allocation
                                                    </Label>
                                                    <Input
                                                        id="labor_cost_allocation"
                                                        name="labor_cost_allocation"
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        required
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.labor_cost_allocation
                                                        }
                                                    />
                                                </div>
                                                <Button
                                                    type="submit"
                                                    disabled={processing}
                                                >
                                                    Save budget
                                                </Button>
                                            </>
                                        )}
                                    </Form>
                                )}
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

ShowDepartment.layout = {
    breadcrumbs: [
        {
            title: 'Departments',
            href: index(),
        },
    ],
};
