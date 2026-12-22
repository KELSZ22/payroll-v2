import { money } from '@/features/payroll/components/payroll-fields';

type Point = { month: string; currency: string; gross_minor: number };
export function PayrollTrend({ points }: { points: Point[] }) {
    const currencies = [...new Set(points.map((point) => point.currency))];
    if (!points.length) {
        return (
            <p className="rounded-lg border p-6 text-sm text-muted-foreground">
                No released payroll in the selected period.
            </p>
        );
    }
    return (
        <div className="grid gap-6 lg:grid-cols-2">
            {currencies.map((currency) => {
                const data = points.filter(
                    (point) => point.currency === currency,
                );
                const maximum = Math.max(
                    ...data.map((point) => point.gross_minor),
                    1,
                );
                return (
                    <figure
                        className="grid gap-4 rounded-xl border bg-card p-5"
                        key={currency}
                    >
                        <figcaption className="font-semibold">
                            Monthly gross pay · {currency}
                        </figcaption>
                        <dl className="grid gap-3">
                            {data.map((point) => (
                                <div key={point.month} className="grid gap-1">
                                    <div className="flex justify-between gap-3 text-sm">
                                        <dt>{point.month}</dt>
                                        <dd className="tabular-nums">
                                            {money(point.gross_minor, currency)}
                                        </dd>
                                    </div>
                                    <div
                                        className="h-2 overflow-hidden rounded-full bg-muted"
                                        aria-hidden
                                    >
                                        <div
                                            className="h-full rounded-full bg-primary"
                                            style={{
                                                width: `${(point.gross_minor / maximum) * 100}%`,
                                            }}
                                        />
                                    </div>
                                </div>
                            ))}
                        </dl>
                    </figure>
                );
            })}
        </div>
    );
}
