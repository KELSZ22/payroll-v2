import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { AnalyticsNav } from '@/features/analytics/components/analytics-nav';
import {
    money,
    selectClass,
} from '@/features/payroll/components/payroll-fields';
import { replay, timeline } from '@/routes/analytics';
import { index as anomalies } from '@/routes/analytics/anomalies';
import type { InsightRun, ReplayEntry } from '@/types/analytics';

type Props = {
    run: InsightRun;
    comparisons: { id: number; name: string }[];
    history: {
        entries: ReplayEntry[];
        comparison: { id: number; name: string } | null;
        net_delta_minor: number | null;
        comparison_only: {
            employee_id: number;
            employee: { first_name?: string; last_name?: string };
            net_minor: number;
        }[];
    };
};
export default function ReplayPayroll({ run, comparisons, history }: Props) {
    return (
        <>
            <Head title={`Replay ${run.name}`} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title={run.name}
                    description={`Saved calculation replay · ${run.calculation_version ?? 'Unknown version'} · ${run.status}`}
                />
                <AnalyticsNav />
                <p className="text-sm text-muted-foreground">
                    Replay uses saved inputs and the supported formula version.
                    Current pay rates and employee assignments are not
                    consulted.
                </p>
                <Form
                    {...replay.form(run.id)}
                    className="flex max-w-2xl flex-wrap items-end gap-3"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid min-w-64 gap-2">
                                <Label htmlFor="compare_id">
                                    Compare against
                                </Label>
                                <select
                                    id="compare_id"
                                    name="compare_id"
                                    className={selectClass}
                                    defaultValue={history.comparison?.id ?? ''}
                                >
                                    <option value="">No comparison</option>
                                    {comparisons.map((comparison) => (
                                        <option
                                            key={comparison.id}
                                            value={comparison.id}
                                        >
                                            {comparison.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.compare_id} />
                            </div>
                            <Button disabled={processing} variant="outline">
                                Compare
                            </Button>
                        </>
                    )}
                </Form>
                {history.comparison && (
                    <p className="rounded-lg border p-4 text-sm">
                        Selected run minus {history.comparison.name}:{' '}
                        <strong>
                            {money(history.net_delta_minor ?? 0, run.currency)}
                        </strong>{' '}
                        net pay. Differences reflect the saved pay periods; they
                        are not forecasts.
                    </p>
                )}
                <Link
                    className="w-fit text-sm underline"
                    href={anomalies(run.id)}
                >
                    Open anomaly checks
                </Link>
                <div className="grid gap-4">
                    {history.entries.map((entry) => (
                        <article
                            className="grid gap-4 rounded-lg border p-5"
                            key={entry.id}
                        >
                            <div className="flex flex-wrap justify-between gap-3">
                                <div>
                                    <h2 className="font-semibold">
                                        {entry.employee.first_name}{' '}
                                        {entry.employee.last_name}
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        {entry.employee.employee_number ??
                                            `Employee ${entry.employee_id}`}
                                    </p>
                                </div>
                                <Badge
                                    variant={
                                        entry.replay.matches
                                            ? 'secondary'
                                            : 'destructive'
                                    }
                                >
                                    {entry.replay.supported
                                        ? entry.replay.matches
                                            ? 'Replay matches'
                                            : 'Totals differ'
                                        : 'Replay unavailable'}
                                </Badge>
                            </div>
                            {entry.replay.error && (
                                <p className="text-sm text-destructive">
                                    {entry.replay.error}
                                </p>
                            )}
                            <dl className="grid gap-3 sm:grid-cols-3">
                                {[
                                    ['Saved gross', entry.gross_minor],
                                    [
                                        'Saved deductions',
                                        entry.deductions_minor,
                                    ],
                                    ['Saved net', entry.net_minor],
                                ].map(([label, value]) => (
                                    <div key={label}>
                                        <dt className="text-sm text-muted-foreground">
                                            {label}
                                        </dt>
                                        <dd className="font-medium">
                                            {money(Number(value), run.currency)}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                            {history.comparison && (
                                <p className="text-sm">
                                    {entry.comparison_net_minor === null
                                        ? 'Added in this run'
                                        : `Comparison net: ${money(entry.comparison_net_minor, run.currency)}`}{' '}
                                    · Difference{' '}
                                    {money(
                                        entry.net_delta_minor ?? 0,
                                        run.currency,
                                    )}
                                </p>
                            )}
                            {entry.replay.supported && (
                                <details>
                                    <summary className="cursor-pointer text-sm font-medium">
                                        Saved attendance, rates, and adjustments
                                    </summary>
                                    <div className="mt-3 overflow-x-auto">
                                        <table className="w-full text-left text-sm">
                                            <thead>
                                                <tr>
                                                    {[
                                                        'Date',
                                                        'Regular minutes',
                                                        'Overtime minutes',
                                                        'Hourly rate',
                                                        'Overtime multiplier',
                                                    ].map((label) => (
                                                        <th
                                                            key={label}
                                                            className="p-2"
                                                        >
                                                            {label}
                                                        </th>
                                                    ))}
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y">
                                                {(
                                                    entry.snapshot.days ?? []
                                                ).map((day, index) => (
                                                    <tr
                                                        key={`${day.attendance_id}-${index}`}
                                                    >
                                                        <td className="p-2">
                                                            {day.work_date}
                                                        </td>
                                                        <td className="p-2">
                                                            {
                                                                day.regular_minutes
                                                            }
                                                        </td>
                                                        <td className="p-2">
                                                            {
                                                                day.overtime_minutes
                                                            }
                                                        </td>
                                                        <td className="p-2">
                                                            {money(
                                                                day.hourly_rate_minor,
                                                                run.currency,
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
                                    <ul className="mt-3 grid gap-2 text-sm">
                                        {(entry.snapshot.adjustments ?? []).map(
                                            (adjustment, index) => (
                                                <li
                                                    key={`${adjustment.code}-${index}`}
                                                >
                                                    {adjustment.kind}:{' '}
                                                    {adjustment.description} ·{' '}
                                                    {money(
                                                        adjustment.amount_minor,
                                                        run.currency,
                                                    )}
                                                </li>
                                            ),
                                        )}
                                    </ul>
                                </details>
                            )}
                        </article>
                    ))}
                </div>
                {history.comparison_only.length > 0 && (
                    <section className="grid gap-3">
                        <h2 className="font-semibold">
                            Only in the comparison run
                        </h2>
                        {history.comparison_only.map((entry) => (
                            <p
                                key={entry.employee_id}
                                className="rounded-lg border p-4 text-sm"
                            >
                                {entry.employee.first_name}{' '}
                                {entry.employee.last_name} ·{' '}
                                {money(entry.net_minor, run.currency)}
                            </p>
                        ))}
                    </section>
                )}
                {!history.entries.length && (
                    <p className="text-sm text-muted-foreground">
                        This run has no saved employee calculations.
                    </p>
                )}
            </div>
        </>
    );
}
ReplayPayroll.layout = {
    breadcrumbs: [{ title: 'Payroll Time Machine', href: timeline() }],
};
