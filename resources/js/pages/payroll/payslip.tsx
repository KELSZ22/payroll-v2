import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { money } from '@/features/payroll/components/payroll-fields';
import { index } from '@/routes/payslips';
import type { PayslipSnapshot, PayrollRun } from '@/types/payroll';

type Props = {
    entry: {
        id: number;
        snapshot: PayslipSnapshot;
        gross_minor: number;
        deductions_minor: number;
        net_minor: number;
    };
    run: PayrollRun;
};
export default function Payslip({ entry, run }: Props) {
    const snapshot = entry.snapshot;
    return (
        <>
            <Head title={`Payslip ${entry.id}`} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={
                            run.status === 'released'
                                ? 'Payslip'
                                : 'Payroll calculation preview'
                        }
                        description={`${run.name} · ${run.status}`}
                    />
                    <Button
                        className="print:hidden"
                        variant="outline"
                        onClick={() => window.print()}
                    >
                        Print / save PDF
                    </Button>
                </div>
                <article className="grid max-w-5xl gap-6 rounded-lg border p-6 print:border-0">
                    <div className="flex flex-wrap justify-between gap-4">
                        <div>
                            <h2 className="text-xl font-semibold">
                                {snapshot.employee.first_name}{' '}
                                {snapshot.employee.last_name}
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                {snapshot.employee.employee_number} ·{' '}
                                {snapshot.department.name}
                            </p>
                        </div>
                        <div className="text-sm">
                            <p>
                                {snapshot.period_start} – {snapshot.period_end}
                            </p>
                            <p className="text-muted-foreground">
                                Calculation: {snapshot.version}
                            </p>
                        </div>
                    </div>
                    <dl className="grid gap-3 sm:grid-cols-3">
                        {[
                            ['Regular pay', snapshot.totals.regular_minor],
                            ['Overtime pay', snapshot.totals.overtime_minor],
                            [
                                'Additional earnings',
                                snapshot.totals.earnings_minor,
                            ],
                            ['Gross pay', entry.gross_minor],
                            ['Deductions', entry.deductions_minor],
                            ['Net pay', entry.net_minor],
                        ].map(([label, value]) => (
                            <div
                                key={label}
                                className="rounded-md bg-muted/50 p-4"
                            >
                                <dt className="text-sm text-muted-foreground">
                                    {label}
                                </dt>
                                <dd className="mt-1 font-semibold tabular-nums">
                                    {money(Number(value), snapshot.currency)}
                                </dd>
                            </div>
                        ))}
                    </dl>
                    <section className="grid gap-3">
                        <h3 className="font-semibold">
                            Attendance and effective rates
                        </h3>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr>
                                        {[
                                            'Work date',
                                            'Regular minutes',
                                            'Overtime minutes',
                                            'Hourly rate',
                                            'Overtime multiplier',
                                        ].map((label) => (
                                            <th key={label} className="p-2">
                                                {label}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {snapshot.days.map((day) => (
                                        <tr key={day.attendance_id}>
                                            <td className="p-2">
                                                {day.work_date}
                                            </td>
                                            <td className="p-2">
                                                {day.regular_minutes}
                                            </td>
                                            <td className="p-2">
                                                {day.overtime_minutes}
                                            </td>
                                            <td className="p-2">
                                                {money(
                                                    day.hourly_rate_minor,
                                                    snapshot.currency,
                                                )}
                                            </td>
                                            <td className="p-2">
                                                {day.overtime_multiplier_bps /
                                                    10000}
                                                ×
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                    <section className="grid gap-3">
                        <h3 className="font-semibold">Itemized adjustments</h3>
                        {snapshot.adjustments.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No additional earnings or deductions.
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {snapshot.adjustments.map((item) => (
                                    <li
                                        key={item.code}
                                        className="flex flex-wrap justify-between gap-3 py-3 text-sm"
                                    >
                                        <div>
                                            <p>
                                                {item.code} · {item.kind}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {item.description}
                                            </p>
                                        </div>
                                        <p className="tabular-nums">
                                            {money(
                                                item.amount_minor,
                                                snapshot.currency,
                                            )}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                    <p className="text-sm text-muted-foreground">
                        Hourly formula version {snapshot.version}. Daily regular
                        pay and overtime are rounded separately, half up to two
                        decimal places. Deductions shown here were explicitly
                        entered for this pay period.
                    </p>
                </article>
            </div>
        </>
    );
}
Payslip.layout = { breadcrumbs: [{ title: 'My payslips', href: index() }] };
