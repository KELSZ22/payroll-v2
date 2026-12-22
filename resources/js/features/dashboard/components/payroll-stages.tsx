import { Link } from '@inertiajs/react';
import { index } from '@/routes/payroll';

const stages = [
    ['draft', 'Draft'],
    ['calculated', 'Calculated'],
    ['pending', 'In approval'],
    ['finalized', 'Finalized'],
    ['released', 'Released'],
    ['cancelled', 'Cancelled'],
];

export function PayrollStages({
    statuses,
    monthLabel,
}: {
    statuses: Record<string, number>;
    monthLabel: string;
}) {
    const total = Object.values(statuses).reduce(
        (sum, count) => sum + count,
        0,
    );
    const maximum = Math.max(...Object.values(statuses), 1);
    return (
        <section
            className="min-w-0 py-6"
            aria-labelledby="payroll-stages-title"
        >
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2
                    id="payroll-stages-title"
                    className="text-base font-semibold"
                >
                    Where payroll stands
                </h2>
                <Link
                    href={index()}
                    className="text-xs font-medium text-primary hover:underline"
                >
                    Open payroll
                </Link>
            </div>
            <p className="mt-1 text-xs text-muted-foreground">
                {total} runs · pay-period end in {monthLabel}
            </p>
            <figure
                data-picture
                aria-label="Payroll runs by current stage"
                className="mt-6"
            >
                <div className="grid gap-4">
                    {stages
                        .filter(
                            ([key]) =>
                                key !== 'cancelled' || statuses.cancelled > 0,
                        )
                        .map(([key, label]) => (
                            <div
                                key={key}
                                className="grid grid-cols-[5.5rem_minmax(0,1fr)_2rem] items-center gap-3 sm:grid-cols-[6rem_minmax(0,1fr)_2rem]"
                            >
                                <span className="text-xs text-muted-foreground">
                                    {label}
                                </span>
                                <div
                                    className="h-6 bg-muted/60"
                                    aria-hidden="true"
                                >
                                    <div
                                        className={`h-full ${key === 'released' ? 'bg-chart-2' : key === 'pending' ? 'bg-chart-4' : 'bg-chart-3/55'}`}
                                        style={{
                                            width: `${((statuses[key] ?? 0) / maximum) * 100}%`,
                                        }}
                                    />
                                </div>
                                <span className="text-right text-sm font-semibold tabular-nums">
                                    {statuses[key] ?? 0}
                                    <span className="sr-only">
                                        {' '}
                                        {label} runs
                                    </span>
                                </span>
                            </div>
                        ))}
                </div>
                <figcaption className="mt-5 text-xs leading-5 text-muted-foreground">
                    {total
                        ? 'Each run is counted once at its current stage. Bar lengths use the same scale.'
                        : 'No payroll runs end in this month.'}
                </figcaption>
            </figure>
        </section>
    );
}
