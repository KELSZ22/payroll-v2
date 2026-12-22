import { Form, Head, Link } from '@inertiajs/react';
import { RecordTable } from '@/components/record-table';
import Heading from '@/components/heading';
import { StatusLabel } from '@/components/status-label';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    money,
    PayrollField,
    PayrollPagination,
    selectClass,
} from '@/features/payroll/components/payroll-fields';
import type {
    DepartmentOption,
    Paginated,
} from '@/features/payroll/components/payroll-fields';
import { index, show, store } from '@/routes/payroll';
import type { PayrollRun } from '@/types/payroll';

type Props = {
    runs: Paginated<PayrollRun>;
    departments: DepartmentOption[];
    can: { create: boolean };
};
export default function Payroll({ runs, departments, can }: Props) {
    return (
        <>
            <Head title="Payroll" />
            <div className="workspace-page">
                <Heading
                    title="Payroll"
                    description="Prepare hourly payroll, review frozen calculations, and complete the approval and release process."
                />
                {can.create && (
                    <details className="entry-disclosure">
                        <summary>Create a payroll run</summary>
                        <div className="border-t p-5 sm:p-6">
                            <Form
                                {...store.form()}
                                className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <PayrollField
                                            id="name"
                                            label="Run name"
                                            error={errors.name}
                                        >
                                            <Input
                                                id="name"
                                                name="name"
                                                maxLength={255}
                                                required
                                                placeholder="December first pay period"
                                            />
                                        </PayrollField>
                                        <PayrollField
                                            id="department_id"
                                            label="Department"
                                            error={errors.department_id}
                                        >
                                            <select
                                                className={selectClass}
                                                id="department_id"
                                                name="department_id"
                                                defaultValue=""
                                                required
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
                                        </PayrollField>
                                        <PayrollField
                                            id="currency"
                                            label="Currency"
                                            error={errors.currency}
                                        >
                                            <Input
                                                id="currency"
                                                name="currency"
                                                pattern="[A-Z]{3}"
                                                maxLength={3}
                                                placeholder="USD"
                                                required
                                            />
                                        </PayrollField>
                                        <PayrollField
                                            id="period_start"
                                            label="Period start (inclusive)"
                                            error={errors.period_start}
                                        >
                                            <Input
                                                id="period_start"
                                                name="period_start"
                                                type="date"
                                                required
                                            />
                                        </PayrollField>
                                        <PayrollField
                                            id="period_end"
                                            label="Period end (inclusive)"
                                            error={errors.period_end}
                                        >
                                            <Input
                                                id="period_end"
                                                name="period_end"
                                                type="date"
                                                required
                                            />
                                        </PayrollField>
                                        <div className="flex items-end">
                                            <Button disabled={processing}>
                                                Create draft
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </div>
                    </details>
                )}
                <section
                    aria-label="Payroll runs"
                    className="grid min-w-0 gap-3"
                >
                    <div className="flex items-baseline justify-between gap-3">
                        <h2 className="text-base font-semibold">
                            Payroll runs
                        </h2>
                        <span className="text-sm text-muted-foreground tabular-nums">
                            {runs.total} records
                        </span>
                    </div>
                    <RecordTable>
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/50">
                                <tr>
                                    {[
                                        'Run',
                                        'Department',
                                        'Period',
                                        'Status',
                                        'Net pay',
                                    ].map((label) => (
                                        <th
                                            className={
                                                label.includes('pay') ||
                                                label === 'Deductions'
                                                    ? 'p-3 text-right'
                                                    : 'p-3'
                                            }
                                            key={label}
                                        >
                                            {label}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {runs.data.map((run) => (
                                    <tr key={run.id}>
                                        <td className="p-3">
                                            <Link
                                                className="font-medium hover:underline"
                                                href={show(run.id)}
                                            >
                                                {run.name}
                                            </Link>
                                        </td>
                                        <td className="p-3">
                                            {run.department.name}
                                        </td>
                                        <td className="p-3">
                                            {run.period_start.slice(0, 10)} –{' '}
                                            {run.period_end.slice(0, 10)}
                                        </td>
                                        <td className="p-3">
                                            <StatusLabel status={run.status} />
                                        </td>
                                        <td className="p-3 text-right whitespace-nowrap">
                                            {money(run.net_minor, run.currency)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {runs.data.length === 0 && (
                            <p className="p-8 text-center text-sm text-muted-foreground">
                                No payroll runs available.
                            </p>
                        )}
                    </RecordTable>
                </section>
                <PayrollPagination page={runs} />
            </div>
        </>
    );
}
Payroll.layout = { breadcrumbs: [{ title: 'Payroll', href: index() }] };
