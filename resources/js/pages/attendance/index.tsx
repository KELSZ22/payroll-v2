import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import { RecordTable } from '@/components/record-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { StatusLabel } from '@/components/status-label';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    PayrollField,
    PayrollPagination,
    selectClass,
} from '@/features/payroll/components/payroll-fields';
import type {
    DepartmentOption,
    Paginated,
    PayrollEmployee,
} from '@/features/payroll/components/payroll-fields';
import { approve, index, store, update } from '@/routes/attendance';

type Entry = {
    id: number;
    employee_id: number;
    department_id: number;
    employee_name: string;
    department_name: string;
    work_date: string;
    regular_minutes: number;
    overtime_minutes: number;
    status: string;
    notes: string | null;
    can_approve: boolean;
    can_update: boolean;
    is_locked: boolean;
};
type Props = {
    entries: Paginated<Entry>;
    employees: PayrollEmployee[];
    departments: DepartmentOption[];
    ownDepartments: DepartmentOption[];
    can: { create: boolean };
};

export default function Attendance({
    entries,
    employees,
    departments,
    ownDepartments,
    can,
}: Props) {
    const [editing, setEditing] = useState<Entry | null>(null);
    const options = departments.length ? departments : ownDepartments;
    return (
        <>
            <Head title="Attendance" />
            <div className="workspace-page">
                <Heading
                    title="Attendance"
                    description="Record daily time in minutes. An independent approver reviews every entry before payroll."
                />
                {(can.create || editing) && (
                    <details
                        className="entry-disclosure"
                        open={editing ? true : undefined}
                    >
                        <summary>
                            {editing
                                ? 'Correct attendance'
                                : 'Record attendance'}
                        </summary>
                        <div className="border-t p-5 sm:p-6">
                            <Form
                                key={editing?.id ?? 'new'}
                                {...(editing
                                    ? update.form(editing.id)
                                    : store.form())}
                                resetOnSuccess
                                onSuccess={() => setEditing(null)}
                                className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <PayrollField
                                            id="employee_id"
                                            label="Employee"
                                            error={errors.employee_id}
                                        >
                                            <select
                                                className={selectClass}
                                                name="employee_id"
                                                id="employee_id"
                                                required
                                                defaultValue={
                                                    editing?.employee_id ?? ''
                                                }
                                            >
                                                <option value="" disabled>
                                                    Select employee
                                                </option>
                                                {employees.map((employee) => (
                                                    <option
                                                        key={employee.id}
                                                        value={employee.id}
                                                    >
                                                        {employee.first_name}{' '}
                                                        {employee.last_name}
                                                    </option>
                                                ))}
                                            </select>
                                        </PayrollField>
                                        <PayrollField
                                            id="department_id"
                                            label="Department"
                                            error={errors.department_id}
                                        >
                                            <select
                                                className={selectClass}
                                                name="department_id"
                                                id="department_id"
                                                required
                                                defaultValue={
                                                    editing?.department_id ?? ''
                                                }
                                            >
                                                <option value="" disabled>
                                                    Select department
                                                </option>
                                                {options.map((department) => (
                                                    <option
                                                        key={department.id}
                                                        value={department.id}
                                                    >
                                                        {department.name}
                                                    </option>
                                                ))}
                                            </select>
                                        </PayrollField>
                                        <PayrollField
                                            id="work_date"
                                            label="Work date"
                                            error={errors.work_date}
                                        >
                                            <Input
                                                id="work_date"
                                                name="work_date"
                                                type="date"
                                                required
                                                defaultValue={
                                                    editing?.work_date
                                                }
                                            />
                                        </PayrollField>
                                        <PayrollField
                                            id="regular_minutes"
                                            label="Regular minutes"
                                            error={errors.regular_minutes}
                                        >
                                            <Input
                                                id="regular_minutes"
                                                name="regular_minutes"
                                                type="number"
                                                min={0}
                                                max={1440}
                                                required
                                                defaultValue={
                                                    editing?.regular_minutes ??
                                                    480
                                                }
                                            />
                                        </PayrollField>
                                        <PayrollField
                                            id="overtime_minutes"
                                            label="Overtime minutes"
                                            error={errors.overtime_minutes}
                                        >
                                            <Input
                                                id="overtime_minutes"
                                                name="overtime_minutes"
                                                type="number"
                                                min={0}
                                                max={1440}
                                                required
                                                defaultValue={
                                                    editing?.overtime_minutes ??
                                                    0
                                                }
                                            />
                                        </PayrollField>
                                        <PayrollField
                                            id="notes"
                                            label="Notes"
                                            error={errors.notes}
                                        >
                                            <Input
                                                id="notes"
                                                name="notes"
                                                maxLength={255}
                                                defaultValue={
                                                    editing?.notes ?? ''
                                                }
                                            />
                                        </PayrollField>
                                        <div className="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-3">
                                            <Button disabled={processing}>
                                                {editing
                                                    ? 'Save correction for review'
                                                    : 'Record time'}
                                            </Button>
                                            {editing && (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setEditing(null)
                                                    }
                                                >
                                                    Cancel correction
                                                </Button>
                                            )}
                                            <InputError
                                                message={errors.attendance}
                                            />
                                        </div>
                                    </>
                                )}
                            </Form>
                        </div>
                    </details>
                )}
                <section
                    aria-label="Time entries"
                    className="grid min-w-0 gap-3"
                >
                    <div className="flex items-baseline justify-between gap-3">
                        <h2 className="text-base font-semibold">
                            Time entries
                        </h2>
                        <span className="text-sm text-muted-foreground tabular-nums">
                            {entries.total} records
                        </span>
                    </div>
                    <RecordTable>
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/50">
                                <tr>
                                    {[
                                        'Employee',
                                        'Department',
                                        'Date',
                                        'Regular / overtime',
                                        'Status',
                                        'Actions',
                                    ].map((label) => (
                                        <th key={label} className="p-3">
                                            {label}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {entries.data.map((entry) => (
                                    <tr key={entry.id}>
                                        <td className="p-3">
                                            {entry.employee_name}
                                        </td>
                                        <td className="p-3">
                                            {entry.department_name}
                                        </td>
                                        <td className="p-3">
                                            {entry.work_date}
                                        </td>
                                        <td className="p-3">
                                            {entry.regular_minutes} /{' '}
                                            {entry.overtime_minutes} min
                                        </td>
                                        <td className="p-3">
                                            <StatusLabel
                                                status={entry.status}
                                            />
                                        </td>
                                        <td className="p-3">
                                            <div className="flex flex-wrap gap-2">
                                                {entry.can_update && (
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            setEditing(entry)
                                                        }
                                                    >
                                                        Correct
                                                    </Button>
                                                )}
                                                {entry.can_approve && (
                                                    <Form
                                                        {...approve.form(
                                                            entry.id,
                                                        )}
                                                    >
                                                        {({
                                                            errors,
                                                            processing,
                                                        }) => (
                                                            <>
                                                                <Button
                                                                    size="sm"
                                                                    disabled={
                                                                        processing
                                                                    }
                                                                >
                                                                    Approve
                                                                </Button>
                                                                <InputError
                                                                    message={
                                                                        errors.attendance
                                                                    }
                                                                />
                                                            </>
                                                        )}
                                                    </Form>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {entries.data.length === 0 && (
                            <p className="p-8 text-center text-sm text-muted-foreground">
                                No attendance entries available.
                            </p>
                        )}
                    </RecordTable>
                </section>
                <PayrollPagination page={entries} />
            </div>
        </>
    );
}
Attendance.layout = { breadcrumbs: [{ title: 'Attendance', href: index() }] };
