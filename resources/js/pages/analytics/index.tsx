import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { AnalyticsNav } from '@/features/analytics/components/analytics-nav';
import { PayrollTrend } from '@/features/analytics/components/payroll-trend';
import {
    money,
    PayrollField,
    selectClass,
} from '@/features/payroll/components/payroll-fields';
import type { DepartmentOption } from '@/features/payroll/components/payroll-fields';
import { index } from '@/routes/analytics';
import type { InsightTotals } from '@/types/analytics';

type Group = InsightTotals & {
    department_id: number;
    department: string;
    currency: string;
    runs: number;
    payslips: number;
};
type Props = {
    analytics: {
        departments: Group[];
        trends: (InsightTotals & { month: string; currency: string })[];
        totals: (InsightTotals & { currency: string })[];
        run_count: number;
    };
    departments: DepartmentOption[];
    filters: { from: string; to: string; department_id: string | number };
};
export default function PayrollAnalytics({
    analytics,
    departments,
    filters,
}: Props) {
    return (
        <>
            <Head title="Payroll analytics" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Department payroll analytics"
                    description="Released payroll grouped by department and currency. Dates refer to the pay-period end date."
                />
                <AnalyticsNav />
                <Form
                    {...index.form()}
                    className="grid items-end gap-3 sm:grid-cols-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <PayrollField
                                id="from"
                                label="From"
                                error={errors.from}
                            >
                                <Input
                                    id="from"
                                    name="from"
                                    type="date"
                                    defaultValue={filters.from}
                                />
                            </PayrollField>
                            <PayrollField
                                id="to"
                                label="Through"
                                error={errors.to}
                            >
                                <Input
                                    id="to"
                                    name="to"
                                    type="date"
                                    defaultValue={filters.to}
                                />
                            </PayrollField>
                            <PayrollField
                                id="department_id"
                                label="Department"
                                error={errors.department_id}
                            >
                                <select
                                    id="department_id"
                                    name="department_id"
                                    defaultValue={filters.department_id}
                                    className={selectClass}
                                >
                                    <option value="">
                                        All authorized departments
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
                            <Button variant="outline" disabled={processing}>
                                Apply filters
                            </Button>
                            <InputError message={errors.analytics} />
                        </>
                    )}
                </Form>
                <div className="grid gap-4 lg:grid-cols-2">
                    {analytics.totals.map((total) => (
                        <section
                            className="rounded-lg border p-5"
                            key={total.currency}
                        >
                            <h2 className="font-semibold">
                                {total.currency} · Released payroll
                            </h2>
                            <dl className="mt-4 grid grid-cols-3 gap-3">
                                {[
                                    ['Gross pay', total.gross_minor],
                                    ['Deductions', total.deductions_minor],
                                    ['Net pay', total.net_minor],
                                ].map(([label, value]) => (
                                    <div key={label}>
                                        <dt className="text-sm text-muted-foreground">
                                            {label}
                                        </dt>
                                        <dd className="font-medium tabular-nums">
                                            {money(
                                                Number(value),
                                                total.currency,
                                            )}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </section>
                    ))}
                </div>
                <PayrollTrend points={analytics.trends} />
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted/50">
                            <tr>
                                {[
                                    'Department',
                                    'Currency',
                                    'Runs / payslips',
                                    'Gross pay',
                                    'Deductions',
                                    'Net pay',
                                ].map((label) => (
                                    <th key={label} className="p-3">
                                        {label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {analytics.departments.map((row) => (
                                <tr
                                    key={`${row.department_id}-${row.currency}`}
                                >
                                    <td className="p-3">{row.department}</td>
                                    <td className="p-3">{row.currency}</td>
                                    <td className="p-3">
                                        {row.runs} / {row.payslips}
                                    </td>
                                    <td className="p-3">
                                        {money(row.gross_minor, row.currency)}
                                    </td>
                                    <td className="p-3">
                                        {money(
                                            row.deductions_minor,
                                            row.currency,
                                        )}
                                    </td>
                                    <td className="p-3">
                                        {money(row.net_minor, row.currency)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {!analytics.departments.length && (
                        <p className="p-6 text-sm text-muted-foreground">
                            No released runs match the filters.
                        </p>
                    )}
                </div>
                <p className="text-sm text-muted-foreground">
                    {analytics.run_count} released runs. Currencies are kept
                    separate. Gross pay excludes employer costs that are not
                    recorded by the hourly payroll foundation.
                </p>
            </div>
        </>
    );
}
PayrollAnalytics.layout = {
    breadcrumbs: [{ title: 'Payroll analytics', href: index() }],
};
