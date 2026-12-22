import { Link } from '@inertiajs/react';
import { index } from '@/routes/attendance';
import type { DashboardOverview } from '@/types/dashboard';

function duration(minutes: number): string {
    return `${Math.floor(minutes / 60)}h${minutes % 60 ? ` ${minutes % 60}m` : ''}`;
}

export function AttendanceChart({
    attendance,
    monthLabel,
    divided = false,
}: {
    attendance: NonNullable<DashboardOverview['attendance']>;
    monthLabel: string;
    divided?: boolean;
}) {
    const { entries, approved, pending, regular_minutes, overtime_minutes } =
        attendance;
    const other = Math.max(0, entries - approved - pending);
    const approvedPercent = entries
        ? Math.round((approved / entries) * 100)
        : 0;
    const circumference = 2 * Math.PI * 64;
    const approvedArc = entries ? (approved / entries) * circumference : 0;
    const pendingArc = entries ? (pending / entries) * circumference : 0;
    const totalMinutes = regular_minutes + overtime_minutes;

    return (
        <section
            className={`min-w-0 py-6 ${divided ? 'xl:border-l xl:pl-8' : ''}`}
            aria-labelledby="attendance-chart-title"
        >
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2
                    id="attendance-chart-title"
                    className="text-base font-semibold"
                >
                    Attendance readiness
                </h2>
                <Link
                    href={index()}
                    className="text-xs font-medium text-primary hover:underline"
                >
                    View entries
                </Link>
            </div>
            <p className="mt-1 text-xs text-muted-foreground">
                {monthLabel} · {entries} time entries
            </p>
            <figure
                data-picture
                aria-label="Attendance approval breakdown"
                className="mt-6"
            >
                <div className="flex flex-wrap items-center justify-center gap-6 sm:justify-start">
                    <div className="relative size-40 shrink-0">
                        <svg
                            viewBox="0 0 160 160"
                            className="size-full -rotate-90"
                            aria-hidden="true"
                        >
                            <circle
                                cx="80"
                                cy="80"
                                r="64"
                                fill="none"
                                stroke="var(--muted)"
                                strokeWidth="14"
                            />
                            <circle
                                cx="80"
                                cy="80"
                                r="64"
                                fill="none"
                                stroke="var(--chart-2)"
                                strokeWidth="14"
                                strokeDasharray={`${approvedArc} ${circumference}`}
                            />
                            <circle
                                cx="80"
                                cy="80"
                                r="64"
                                fill="none"
                                stroke="var(--chart-4)"
                                strokeWidth="14"
                                strokeDasharray={`${pendingArc} ${circumference}`}
                                strokeDashoffset={-approvedArc}
                            />
                        </svg>
                        <div className="absolute inset-0 flex flex-col items-center justify-center">
                            <span className="text-3xl font-semibold tracking-tight tabular-nums">
                                {entries ? `${approvedPercent}%` : '—'}
                            </span>
                            <span className="mt-1 text-xs text-muted-foreground">
                                approved
                            </span>
                        </div>
                    </div>
                    <dl className="grid min-w-28 flex-1 gap-4 text-sm">
                        {[
                            {
                                label: 'Approved',
                                value: approved,
                                color: 'bg-chart-2',
                            },
                            {
                                label: 'Pending review',
                                value: pending,
                                color: 'bg-chart-4',
                            },
                            ...(other
                                ? [
                                      {
                                          label: 'Other entries',
                                          value: other,
                                          color: 'bg-muted-foreground',
                                      },
                                  ]
                                : []),
                        ].map((item) => (
                            <div
                                key={item.label}
                                className="flex items-center justify-between gap-4"
                            >
                                <dt className="flex items-center gap-2 text-muted-foreground">
                                    <span
                                        aria-hidden
                                        className={`size-2 rounded-full ${item.color}`}
                                    />
                                    {item.label}
                                </dt>
                                <dd className="font-semibold tabular-nums">
                                    {item.value}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </div>
                <figcaption className="mt-4 text-xs leading-5 text-muted-foreground">
                    {entries
                        ? `${approved} of ${entries} entries approved for payroll.`
                        : 'No attendance recorded for this month.'}
                </figcaption>
            </figure>
            <figure
                data-picture
                aria-label="Approved regular and overtime hours"
                className="mt-6 border-t pt-5"
            >
                <div className="flex flex-wrap items-baseline justify-between gap-2">
                    <h3 className="text-sm font-medium">Approved time</h3>
                    <span className="text-lg font-semibold tabular-nums">
                        {duration(totalMinutes)}
                    </span>
                </div>
                <div
                    className="mt-3 flex h-3 overflow-hidden rounded-sm bg-muted"
                    aria-hidden="true"
                >
                    <span
                        className="bg-chart-2"
                        style={{
                            width: `${totalMinutes ? (regular_minutes / totalMinutes) * 100 : 0}%`,
                        }}
                    />
                    <span
                        className="bg-chart-3"
                        style={{
                            width: `${totalMinutes ? (overtime_minutes / totalMinutes) * 100 : 0}%`,
                        }}
                    />
                </div>
                <figcaption className="mt-3 flex flex-wrap justify-between gap-3 text-xs text-muted-foreground">
                    <span>
                        Regular{' '}
                        <strong className="ml-1 font-medium text-foreground">
                            {duration(regular_minutes)}
                        </strong>
                    </span>
                    <span>
                        Overtime{' '}
                        <strong className="ml-1 font-medium text-foreground">
                            {duration(overtime_minutes)}
                        </strong>
                    </span>
                </figcaption>
            </figure>
        </section>
    );
}
