import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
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
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Payroll"
                    description="Prepare hourly payroll, review frozen calculations, and complete the approval and release process."
                />
                {can.create && (
                    <section className="rounded-lg border p-5">
                        <h2 className="mb-4 text-lg font-semibold">
                            Create a payroll run
                        </h2>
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
                                            {departments.map((department) => (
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
                    </section>
                )}
                <div className="overflow-x-auto rounded-lg border">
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
                                    <th className="p-3" key={label}>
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
                                        <Badge variant="secondary">
                                            {run.status}
                                        </Badge>
                                    </td>
                                    <td className="p-3">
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
                </div>
                <PayrollPagination page={runs} />
            </div>
        </>
    );
}
Payroll.layout = { breadcrumbs: [{ title: 'Payroll', href: index() }] };
