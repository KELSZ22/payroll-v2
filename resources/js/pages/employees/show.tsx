import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { selectClass } from '@/features/employees/components/employee-form';
import { archive, edit, index, restore, show } from '@/routes/employees';
import { store as assign } from '@/routes/employees/assignments';
import { store as transfer } from '@/routes/employees/transfers';
import type {
    EmployeeAssignment,
    EmployeeDepartment,
    EmployeeProfile,
} from '@/types/employees';

type Props = {
    employee: EmployeeProfile;
    departments: EmployeeDepartment[];
    assignments: EmployeeAssignment[];
    transfers: {
        id: number;
        from: string;
        to: string;
        effective_on: string;
        reason: string | null;
    }[];
    history: {
        id: number;
        event: string;
        effective_on: string;
        created_at: string;
        profile: Record<string, string | null>;
    }[];
    can: {
        update: boolean;
        archive: boolean;
        restore: boolean;
        transfer: boolean;
    };
};

export default function ShowEmployee({
    employee,
    departments,
    assignments,
    transfers,
    history,
    can,
}: Props) {
    return (
        <>
            <Head title={employee.full_name} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={employee.full_name}
                        description={`${employee.employee_number} · ${employee.email}`}
                    />
                    <div className="flex flex-wrap gap-2">
                        {can.update && (
                            <Button asChild>
                                <Link href={edit(employee.id)}>
                                    Edit profile
                                </Link>
                            </Button>
                        )}
                        {can.archive && (
                            <Form {...archive.form(employee.id)}>
                                {({ processing }) => (
                                    <Button
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        Archive employee
                                    </Button>
                                )}
                            </Form>
                        )}
                        {can.restore && (
                            <Form {...restore.form(employee.id)}>
                                {({ processing }) => (
                                    <Button
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        Restore as inactive
                                    </Button>
                                )}
                            </Form>
                        )}
                    </div>
                </div>
                <section
                    className="grid gap-4 rounded-lg border p-5 sm:grid-cols-3"
                    aria-label="Employee profile"
                >
                    <div>
                        <p className="text-sm text-muted-foreground">Status</p>
                        <Badge variant="secondary">{employee.status}</Badge>
                    </div>
                    {[
                        ['Job title', employee.job_title],
                        [
                            'Employment type',
                            employee.employment_type?.replace('_', ' '),
                        ],
                        ['Phone', employee.phone],
                        ['Hire date', employee.hired_on],
                        ['Employment end date', employee.ended_on],
                    ].map(([label, value]) => (
                        <div key={label}>
                            <p className="text-sm text-muted-foreground">
                                {label}
                            </p>
                            <p className="text-sm font-medium">
                                {value ?? '—'}
                            </p>
                        </div>
                    ))}
                </section>
                <section className="grid gap-4">
                    <h2 className="text-lg font-semibold">
                        Department assignments
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        The end date is the first day an assignment is no longer
                        active. Future assignments take effect on their start
                        date.
                    </p>
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/50">
                                <tr>
                                    <th className="p-3">Department</th>
                                    <th className="p-3">Type</th>
                                    <th className="p-3">Start</th>
                                    <th className="p-3">End (exclusive)</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {assignments.map((assignment) => (
                                    <tr key={assignment.id}>
                                        <td className="p-3">
                                            {assignment.department.name}
                                        </td>
                                        <td className="p-3">
                                            {assignment.assignment_type}
                                        </td>
                                        <td className="p-3">
                                            {assignment.starts_on}
                                        </td>
                                        <td className="p-3">
                                            {assignment.ends_on ?? 'Ongoing'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {assignments.length === 0 && (
                            <p className="p-5 text-sm text-muted-foreground">
                                No department assignments available.
                            </p>
                        )}
                    </div>
                </section>
                <div className="grid items-start gap-6 lg:grid-cols-2">
                    {can.update && employee.status === 'active' && (
                        <section className="rounded-lg border p-5">
                            <h2 className="mb-4 text-lg font-semibold">
                                Add department assignment
                            </h2>
                            <Form
                                {...assign.form(employee.id)}
                                resetOnSuccess
                                className="grid gap-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="assignment-department">
                                                Department
                                            </Label>
                                            <select
                                                className={selectClass}
                                                id="assignment-department"
                                                name="department_id"
                                                required
                                                defaultValue=""
                                            >
                                                <option value="" disabled>
                                                    Select department
                                                </option>
                                                {departments.map(
                                                    (department) => (
                                                        <option
                                                            key={department.id}
                                                            value={
                                                                department.id
                                                            }
                                                        >
                                                            {department.name}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                            <InputError
                                                message={errors.department_id}
                                            />
                                            <InputError
                                                message={errors.employee_id}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="assignment-type">
                                                Type
                                            </Label>
                                            <select
                                                className={selectClass}
                                                id="assignment-type"
                                                name="assignment_type"
                                                defaultValue="secondary"
                                            >
                                                <option value="secondary">
                                                    Secondary
                                                </option>
                                                <option value="primary">
                                                    Primary
                                                </option>
                                            </select>
                                            <InputError
                                                message={errors.assignment_type}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="assignment-start">
                                                Start date
                                            </Label>
                                            <Input
                                                id="assignment-start"
                                                name="starts_on"
                                                type="date"
                                                required
                                            />
                                            <InputError
                                                message={errors.starts_on}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="assignment-end">
                                                End date (optional, exclusive)
                                            </Label>
                                            <Input
                                                id="assignment-end"
                                                name="ends_on"
                                                type="date"
                                            />
                                            <InputError
                                                message={errors.ends_on}
                                            />
                                        </div>
                                        <Button disabled={processing}>
                                            Add assignment
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </section>
                    )}
                    {can.transfer && (
                        <section className="rounded-lg border p-5">
                            <h2 className="mb-4 text-lg font-semibold">
                                Transfer employee
                            </h2>
                            <Form
                                {...transfer.form(employee.id)}
                                resetOnSuccess
                                className="grid gap-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="transfer-from">
                                                From department
                                            </Label>
                                            <select
                                                className={selectClass}
                                                id="transfer-from"
                                                name="from_department_id"
                                                required
                                                defaultValue=""
                                            >
                                                <option value="" disabled>
                                                    Select source
                                                </option>
                                                {departments
                                                    .filter((department) =>
                                                        assignments.some(
                                                            (assignment) =>
                                                                assignment
                                                                    .department
                                                                    .id ===
                                                                department.id,
                                                        ),
                                                    )
                                                    .map((department) => (
                                                        <option
                                                            key={department.id}
                                                            value={
                                                                department.id
                                                            }
                                                        >
                                                            {department.name}
                                                        </option>
                                                    ))}
                                            </select>
                                            <InputError
                                                message={
                                                    errors.from_department_id
                                                }
                                            />
                                            <InputError
                                                message={errors.employee_id}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="transfer-to">
                                                To department
                                            </Label>
                                            <select
                                                className={selectClass}
                                                id="transfer-to"
                                                name="to_department_id"
                                                required
                                                defaultValue=""
                                            >
                                                <option value="" disabled>
                                                    Select destination
                                                </option>
                                                {departments.map(
                                                    (department) => (
                                                        <option
                                                            key={department.id}
                                                            value={
                                                                department.id
                                                            }
                                                        >
                                                            {department.name}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                            <InputError
                                                message={
                                                    errors.to_department_id
                                                }
                                            />
                                            <InputError
                                                message={errors.assignment_type}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="transfer-date">
                                                Effective date
                                            </Label>
                                            <Input
                                                id="transfer-date"
                                                name="effective_on"
                                                type="date"
                                                required
                                            />
                                            <InputError
                                                message={errors.effective_on}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="transfer-reason">
                                                Reason
                                            </Label>
                                            <Input
                                                id="transfer-reason"
                                                name="reason"
                                                required
                                                maxLength={255}
                                            />
                                            <InputError
                                                message={errors.reason}
                                            />
                                        </div>
                                        <Button disabled={processing}>
                                            Record transfer
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </section>
                    )}
                </div>
                <section className="grid gap-4">
                    <h2 className="text-lg font-semibold">Transfer history</h2>
                    {transfers.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No transfers recorded.
                        </p>
                    ) : (
                        <ol className="grid gap-3">
                            {transfers.map((item) => (
                                <li
                                    key={item.id}
                                    className="rounded-lg border p-4"
                                >
                                    <p className="text-sm font-medium">
                                        {item.from} → {item.to}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {item.effective_on} · {item.reason}
                                    </p>
                                </li>
                            ))}
                        </ol>
                    )}
                </section>
                <section className="grid gap-4">
                    <h2 className="text-lg font-semibold">
                        Employment timeline
                    </h2>
                    {history.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Profile changes will appear here. Existing
                            department history is shown above.
                        </p>
                    ) : (
                        <ol className="grid gap-3">
                            {history.map((item) => (
                                <li
                                    key={item.id}
                                    className="rounded-lg border p-4"
                                >
                                    <div className="flex flex-wrap justify-between gap-2">
                                        <p className="text-sm font-medium capitalize">
                                            {item.event}
                                        </p>
                                        <time className="text-sm text-muted-foreground">
                                            {item.effective_on.slice(0, 10)}
                                        </time>
                                    </div>
                                    <p className="text-sm text-muted-foreground">
                                        {item.profile.reason ??
                                            'Employment status changed'}
                                    </p>
                                    <dl className="mt-3 grid gap-2 text-sm sm:grid-cols-3">
                                        {Object.entries(item.profile)
                                            .filter(([key]) => key !== 'reason')
                                            .map(([key, value]) => (
                                                <div key={key}>
                                                    <dt className="text-muted-foreground">
                                                        {key.replaceAll(
                                                            '_',
                                                            ' ',
                                                        )}
                                                    </dt>
                                                    <dd>{value ?? '—'}</dd>
                                                </div>
                                            ))}
                                    </dl>
                                </li>
                            ))}
                        </ol>
                    )}
                </section>
            </div>
        </>
    );
}

ShowEmployee.layout = ({ employee }: Props) => ({
    breadcrumbs: [
        { title: 'Employees', href: index() },
        { title: employee.full_name, href: show(employee.id) },
    ],
});
