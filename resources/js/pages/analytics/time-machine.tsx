import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { AnalyticsNav } from '@/features/analytics/components/analytics-nav';
import {
    money,
    PayrollPagination,
} from '@/features/payroll/components/payroll-fields';
import type { Paginated } from '@/features/payroll/components/payroll-fields';
import { replay, timeline } from '@/routes/analytics';
import { index as anomalies } from '@/routes/analytics/anomalies';
import type { InsightRun } from '@/types/analytics';
export default function TimeMachine({ runs }: { runs: Paginated<InsightRun> }) {
    return (
        <>
            <Head title="Payroll Time Machine" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Payroll Time Machine"
                    description="Inspect and replay saved payroll snapshots, including cancelled runs, without changing payroll history."
                />
                <AnalyticsNav />
                <div className="grid gap-3">
                    {runs.data.map((run) => (
                        <article
                            key={run.id}
                            className="flex flex-wrap items-center justify-between gap-4 rounded-lg border p-5"
                        >
                            <div>
                                <Link
                                    className="font-semibold hover:underline"
                                    href={replay(run.id)}
                                >
                                    {run.name}
                                </Link>
                                <p className="text-sm text-muted-foreground">
                                    {run.department?.name} ·{' '}
                                    {run.period_start.slice(0, 10)} –{' '}
                                    {run.period_end.slice(0, 10)}
                                </p>
                                <p className="text-sm">
                                    {money(run.net_minor, run.currency)} ·{' '}
                                    {run.calculation_version}
                                </p>
                            </div>
                            <div className="flex flex-wrap items-center gap-3">
                                <Badge variant="secondary">{run.status}</Badge>
                                <Link
                                    className="text-sm underline"
                                    href={replay(run.id)}
                                >
                                    Replay / compare
                                </Link>
                                <Link
                                    className="text-sm underline"
                                    href={anomalies(run.id)}
                                >
                                    Anomaly checks
                                </Link>
                            </div>
                        </article>
                    ))}
                    {!runs.data.length && (
                        <p className="rounded-lg border p-8 text-sm text-muted-foreground">
                            Calculated payroll snapshots will appear here.
                        </p>
                    )}
                </div>
                <PayrollPagination page={runs} />
            </div>
        </>
    );
}
TimeMachine.layout = {
    breadcrumbs: [{ title: 'Payroll Time Machine', href: timeline() }],
};
