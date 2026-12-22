import { Link } from '@inertiajs/react';
import { ChartNoAxesCombined } from 'lucide-react';
import { useId, useState } from 'react';
import { Label } from '@/components/ui/label';
import { selectClass } from '@/features/payroll/components/payroll-fields';
import { dashboardMoney as money } from '@/features/dashboard/lib/format';
import { dashboard } from '@/routes';
import { index as analyticsIndex } from '@/routes/analytics';
import { index as payrollIndex } from '@/routes/payroll';
import type { DashboardOverview } from '@/types/dashboard';

type Props = {
    payroll: NonNullable<DashboardOverview['payroll']>;
    monthLabel: string;
    analytics: boolean;
};

const axisFormat = new Intl.NumberFormat('en-US', {
    notation: 'compact',
    maximumFractionDigits: 1,
});

export function PayrollOverview({ payroll, monthLabel, analytics }: Props) {
    const [currency, setCurrency] = useState(payroll.series[0]?.currency ?? '');
    const [inspectedMonth, setInspectedMonth] = useState<string | null>(null);
    const gradientId = useId();
    const selected =
        payroll.series.find((item) => item.currency === currency) ??
        payroll.series[0];
    const current =
        selected?.months.find((point) => point.month === inspectedMonth) ??
        selected?.months.at(-1);
    const maximum = Math.max(
        ...(selected?.months.map((point) => point.net_minor) ?? []),
        100,
    );
    const magnitude = 10 ** Math.floor(Math.log10(maximum));
    const ceiling = Math.ceil(maximum / magnitude) * magnitude;
    const points =
        selected?.months.map((point, index, all) => ({
            ...point,
            x: 8 + (index / Math.max(all.length - 1, 1)) * 704,
            y: 224 - (point.net_minor / ceiling) * 208,
        })) ?? [];
    const line = points
        .map((point, index) => `${index ? 'L' : 'M'} ${point.x} ${point.y}`)
        .join(' ');
    const area = points.length
        ? `${line} L ${points.at(-1)!.x} 224 L ${points[0].x} 224 Z`
        : '';
    const active = points.find((point) => point.month === current?.month);

    return (
        <section
            className="min-w-0 py-6"
            aria-labelledby="payroll-overview-title"
        >
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2
                        id="payroll-overview-title"
                        className="text-base font-semibold"
                    >
                        Payroll trend
                    </h2>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Six months of released net pay · through {monthLabel}
                    </p>
                </div>
                {payroll.series.length > 1 && (
                    <div className="flex items-center gap-2">
                        <Label
                            htmlFor="chart-currency"
                            className="text-xs text-muted-foreground"
                        >
                            Currency
                        </Label>
                        <select
                            id="chart-currency"
                            className={`${selectClass} w-24`}
                            value={selected?.currency ?? ''}
                            onChange={(event) =>
                                setCurrency(event.target.value)
                            }
                        >
                            {payroll.series.map((item) => (
                                <option
                                    key={item.currency}
                                    value={item.currency}
                                >
                                    {item.currency}
                                </option>
                            ))}
                        </select>
                    </div>
                )}
            </div>
            {selected && current ? (
                <>
                    <div
                        className="mt-6 flex flex-wrap items-end justify-between gap-4"
                        aria-live="polite"
                        aria-atomic="true"
                    >
                        <div>
                            <p className="text-3xl font-semibold tracking-tight tabular-nums sm:text-4xl">
                                {money(current.net_minor, selected.currency)}
                            </p>
                            <p className="mt-2 text-xs text-muted-foreground">
                                Net pay · {current.month} · {current.runs}{' '}
                                released {current.runs === 1 ? 'run' : 'runs'}
                            </p>
                        </div>
                        <div className="flex gap-5 text-xs">
                            <div>
                                <p className="text-muted-foreground">
                                    Gross pay
                                </p>
                                <p className="mt-1 font-medium tabular-nums">
                                    {money(
                                        current.gross_minor,
                                        selected.currency,
                                    )}
                                </p>
                            </div>
                            <div>
                                <p className="text-muted-foreground">
                                    Deductions
                                </p>
                                <p className="mt-1 font-medium tabular-nums">
                                    {money(
                                        current.deductions_minor,
                                        selected.currency,
                                    )}
                                </p>
                            </div>
                        </div>
                    </div>
                    <figure
                        data-picture
                        aria-label={`Six-month net payroll trend in ${selected.currency}`}
                        className="mt-7"
                    >
                        <div className="grid grid-cols-[3rem_minmax(0,1fr)] gap-2 sm:grid-cols-[3.5rem_minmax(0,1fr)]">
                            <div
                                className="relative h-60 text-[11px] text-muted-foreground"
                                aria-hidden="true"
                            >
                                {[1, 0.75, 0.5, 0.25, 0].map((ratio) => (
                                    <span
                                        key={ratio}
                                        className="absolute right-0 -translate-y-1/2 tabular-nums"
                                        style={{
                                            top: `${((224 - ratio * 208) / 240) * 100}%`,
                                        }}
                                    >
                                        {axisFormat.format(
                                            (ceiling * ratio) / 100,
                                        )}
                                    </span>
                                ))}
                            </div>
                            <div className="relative h-60">
                                <svg
                                    viewBox="0 0 720 240"
                                    preserveAspectRatio="none"
                                    className="h-full w-full overflow-visible"
                                    aria-hidden="true"
                                >
                                    <defs>
                                        <linearGradient
                                            id={gradientId}
                                            x1="0"
                                            x2="0"
                                            y1="0"
                                            y2="1"
                                        >
                                            <stop
                                                offset="0%"
                                                stopColor="var(--chart-2)"
                                                stopOpacity=".18"
                                            />
                                            <stop
                                                offset="100%"
                                                stopColor="var(--chart-2)"
                                                stopOpacity=".01"
                                            />
                                        </linearGradient>
                                    </defs>
                                    {[0, 0.25, 0.5, 0.75, 1].map((ratio) => (
                                        <line
                                            key={ratio}
                                            x1="0"
                                            x2="720"
                                            y1={224 - ratio * 208}
                                            y2={224 - ratio * 208}
                                            stroke="var(--border)"
                                            vectorEffect="non-scaling-stroke"
                                            strokeDasharray={
                                                ratio ? '3 5' : undefined
                                            }
                                        />
                                    ))}
                                    <path
                                        d={area}
                                        fill={`url(#${gradientId})`}
                                    />
                                    <path
                                        d={line}
                                        fill="none"
                                        stroke="var(--chart-2)"
                                        strokeWidth="3"
                                        vectorEffect="non-scaling-stroke"
                                        strokeLinejoin="round"
                                    />
                                    {active && (
                                        <line
                                            x1={active.x}
                                            x2={active.x}
                                            y1={active.y}
                                            y2="224"
                                            stroke="var(--chart-2)"
                                            strokeOpacity=".4"
                                            strokeDasharray="3 4"
                                            vectorEffect="non-scaling-stroke"
                                        />
                                    )}
                                </svg>
                                {points.map((point) => (
                                    <button
                                        key={point.month}
                                        type="button"
                                        className="absolute flex size-11 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full outline-offset-0 focus-visible:outline-2 focus-visible:outline-ring"
                                        style={{
                                            left: `${(point.x / 720) * 100}%`,
                                            top: `${(point.y / 240) * 100}%`,
                                        }}
                                        onClick={() =>
                                            setInspectedMonth(point.month)
                                        }
                                        aria-pressed={
                                            point.month === current.month
                                        }
                                        aria-label={`${point.month}: ${money(point.net_minor, selected.currency)} net pay`}
                                    >
                                        <span
                                            aria-hidden
                                            className={`rounded-full border-2 border-card bg-chart-2 ${point.month === current.month ? 'size-3.5 ring-4 ring-chart-2/15' : 'size-2.5'}`}
                                        />
                                    </button>
                                ))}
                            </div>
                            <div />
                            <div
                                className="flex justify-between text-xs text-muted-foreground"
                                aria-hidden="true"
                            >
                                {selected.months.map((point) => (
                                    <span key={point.month}>{point.label}</span>
                                ))}
                            </div>
                        </div>
                        <figcaption className="mt-4 flex flex-wrap items-center justify-between gap-3 text-xs text-muted-foreground">
                            <span>
                                Net pay in {selected.currency}. Select a point
                                to inspect a month.
                            </span>
                            <Link
                                href={dashboard({
                                    query: { month: current.month },
                                })}
                                preserveState
                                preserveScroll
                                className="font-medium text-primary hover:underline"
                            >
                                Open {current.label} overview
                            </Link>
                        </figcaption>
                    </figure>
                    <details className="mt-4 text-xs text-muted-foreground">
                        <summary className="inline-flex min-h-11 w-fit cursor-pointer items-center py-2 text-sm">
                            View chart data
                        </summary>
                        <div className="mt-3 overflow-x-auto">
                            <table className="w-full text-left">
                                <thead>
                                    <tr>
                                        <th className="py-2 font-medium">
                                            Month
                                        </th>
                                        <th className="py-2 font-medium">
                                            Gross
                                        </th>
                                        <th className="py-2 font-medium">
                                            Deductions
                                        </th>
                                        <th className="py-2 font-medium">
                                            Net
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {selected.months.map((point) => (
                                        <tr
                                            key={point.month}
                                            className="border-t"
                                        >
                                            <td className="py-2">
                                                {point.month}
                                            </td>
                                            <td className="py-2">
                                                {money(
                                                    point.gross_minor,
                                                    selected.currency,
                                                )}
                                            </td>
                                            <td className="py-2">
                                                {money(
                                                    point.deductions_minor,
                                                    selected.currency,
                                                )}
                                            </td>
                                            <td className="py-2">
                                                {money(
                                                    point.net_minor,
                                                    selected.currency,
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </details>
                    {analytics && (
                        <Link
                            className="mt-2 inline-block text-xs font-medium text-primary hover:underline"
                            href={analyticsIndex()}
                        >
                            Explore department analytics
                        </Link>
                    )}
                </>
            ) : (
                <div className="flex min-h-80 flex-col items-start justify-center gap-3">
                    <ChartNoAxesCombined
                        className="size-9 text-muted-foreground"
                        strokeWidth={1.5}
                    />
                    <p className="font-medium">
                        Your payroll trend starts here
                    </p>
                    <p className="max-w-sm text-sm leading-6 text-muted-foreground">
                        Released payroll from the six-month window will appear
                        here. Drafts and cancelled runs are excluded.
                    </p>
                    <Link
                        className="text-sm font-medium text-primary hover:underline"
                        href={payrollIndex()}
                    >
                        Open payroll
                    </Link>
                </div>
            )}
        </section>
    );
}
