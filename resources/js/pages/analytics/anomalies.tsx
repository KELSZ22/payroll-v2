import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { AnalyticsNav } from '@/features/analytics/components/analytics-nav';
import {
    PayrollField,
    PayrollPagination,
    selectClass,
} from '@/features/payroll/components/payroll-fields';
import type { Paginated } from '@/features/payroll/components/payroll-fields';
import { replay, timeline } from '@/routes/analytics';
import { review, store } from '@/routes/analytics/anomalies';
import type { AnomalyScan, InsightRun } from '@/types/analytics';

type Props = {
    run: InsightRun;
    scans: Paginated<AnomalyScan>;
    rules: {
        overtime_share_percent: number;
        deduction_share_percent: number;
        net_change_percent: number;
        minimum_net_change_minor: number;
        baseline: string;
    };
    canReview: boolean;
};
export default function Anomalies({ run, scans, rules, canReview }: Props) {
    return (
        <>
            <Head title={`Anomaly checks · ${run.name}`} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title={`Anomaly checks · ${run.name}`}
                    description="Explainable payroll review prompts. Findings and review notes are saved with each scan."
                />
                <AnalyticsNav />
                <Link className="w-fit text-sm underline" href={replay(run.id)}>
                    Inspect saved calculations
                </Link>
                <section className="grid gap-2 rounded-lg border p-5 text-sm">
                    <h2 className="font-semibold">Review rules</h2>
                    <p>
                        Overtime above {rules.overtime_share_percent}% of paid
                        minutes; deductions above{' '}
                        {rules.deduction_share_percent}% of gross pay; net
                        changes of at least {rules.net_change_percent}% and 10
                        currency units; zero net pay; inconsistent or
                        unsupported saved calculations.
                    </p>
                    <p className="text-muted-foreground">
                        {rules.baseline} Findings are advisory. Reviewing a
                        finding does not approve, finalize, or release payroll.
                    </p>
                </section>
                {canReview && (
                    <Form {...store.form(run.id)}>
                        {({ errors, processing }) => (
                            <div className="grid gap-2">
                                <Button className="w-fit" disabled={processing}>
                                    Run new anomaly scan
                                </Button>
                                <InputError message={errors.scan} />
                            </div>
                        )}
                    </Form>
                )}
                {scans.data.map((scan) => (
                    <section
                        key={scan.id}
                        className="grid gap-4 rounded-lg border p-5"
                    >
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <h2 className="font-semibold">
                                Scan #{scan.id} ·{' '}
                                {scan.created_at.slice(0, 19).replace('T', ' ')}
                            </h2>
                            <span className="text-xs text-muted-foreground">
                                {scan.version} · {scan.findings.length} findings
                            </span>
                        </div>
                        {!scan.findings.length && (
                            <p className="text-sm text-muted-foreground">
                                No findings from these checks.
                            </p>
                        )}
                        {scan.findings.map((finding) => {
                            const recorded = scan.reviews.find(
                                (item) => item.finding_key === finding.key,
                            );
                            return (
                                <article
                                    key={finding.key}
                                    className="grid gap-3 rounded-lg bg-muted/30 p-4"
                                >
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge
                                            variant={
                                                finding.severity === 'critical'
                                                    ? 'destructive'
                                                    : 'secondary'
                                            }
                                        >
                                            {finding.severity}
                                        </Badge>
                                        <h3 className="text-sm font-semibold">
                                            {finding.employee.first_name}{' '}
                                            {finding.employee.last_name}
                                        </h3>
                                    </div>
                                    <p className="text-sm">{finding.message}</p>
                                    {finding.baseline_run_id && (
                                        <Link
                                            className="text-sm underline"
                                            href={replay(
                                                finding.baseline_run_id,
                                            )}
                                        >
                                            View comparison baseline
                                        </Link>
                                    )}
                                    {recorded ? (
                                        <div className="rounded-md border p-3 text-sm">
                                            <p className="font-medium capitalize">
                                                {recorded.decision}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {recorded.note}
                                            </p>
                                        </div>
                                    ) : (
                                        canReview && (
                                            <Form
                                                {...review.form(scan.id)}
                                                className="grid items-end gap-3 md:grid-cols-3"
                                            >
                                                {({ errors, processing }) => (
                                                    <>
                                                        <input
                                                            type="hidden"
                                                            name="finding_key"
                                                            value={finding.key}
                                                        />
                                                        <PayrollField
                                                            id={`decision-${scan.id}-${finding.key}`}
                                                            label="Review outcome"
                                                            error={
                                                                errors.decision
                                                            }
                                                        >
                                                            <select
                                                                id={`decision-${scan.id}-${finding.key}`}
                                                                className={
                                                                    selectClass
                                                                }
                                                                name="decision"
                                                            >
                                                                <option value="acknowledged">
                                                                    Acknowledge
                                                                    for review
                                                                </option>
                                                                <option value="dismissed">
                                                                    Dismiss with
                                                                    explanation
                                                                </option>
                                                            </select>
                                                        </PayrollField>
                                                        <PayrollField
                                                            id={`note-${scan.id}-${finding.key}`}
                                                            label="Review note"
                                                            error={errors.note}
                                                        >
                                                            <Input
                                                                id={`note-${scan.id}-${finding.key}`}
                                                                name="note"
                                                                maxLength={1000}
                                                                required
                                                            />
                                                        </PayrollField>
                                                        <Button
                                                            disabled={
                                                                processing
                                                            }
                                                            variant="outline"
                                                        >
                                                            Record review
                                                        </Button>
                                                        <InputError
                                                            message={
                                                                errors.review
                                                            }
                                                        />
                                                        <InputError
                                                            message={
                                                                errors.finding_key
                                                            }
                                                        />
                                                    </>
                                                )}
                                            </Form>
                                        )
                                    )}
                                </article>
                            );
                        })}
                    </section>
                ))}
                {!scans.data.length && (
                    <p className="rounded-lg border p-8 text-sm text-muted-foreground">
                        No saved anomaly scans for this run.
                    </p>
                )}
                <PayrollPagination page={scans} />
            </div>
        </>
    );
}
Anomalies.layout = {
    breadcrumbs: [{ title: 'Payroll Time Machine', href: timeline() }],
};
