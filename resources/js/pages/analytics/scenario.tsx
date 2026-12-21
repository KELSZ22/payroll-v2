import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { AnalyticsNav } from '@/features/analytics/components/analytics-nav';
import { money } from '@/features/payroll/components/payroll-fields';
import { replay, workforce } from '@/routes/analytics';
import type { Scenario } from '@/types/analytics';
export default function ScenarioResult({ scenario }: { scenario: Scenario }) {
    const result = scenario.result;
    return (
        <>
            <Head title={scenario.name} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title={scenario.name}
                    description={`Saved workforce scenario · ${scenario.version} · ${scenario.created_at.slice(0, 10)}`}
                />
                <AnalyticsNav />
                <Link
                    className="w-fit text-sm underline"
                    href={replay(scenario.run.id)}
                >
                    Baseline: {scenario.run.name}
                </Link>
                <div className="grid gap-4 sm:grid-cols-3">
                    {[
                        [
                            'Headcount',
                            `${result.baseline_headcount} → ${result.projected_headcount}`,
                        ],
                        [
                            'Hourly rate change',
                            `${scenario.inputs.rate_change_percent}%`,
                        ],
                        [
                            'Overtime minutes change',
                            `${scenario.inputs.overtime_change_percent}%`,
                        ],
                    ].map(([label, value]) => (
                        <div key={label} className="rounded-lg border p-5">
                            <p className="text-sm text-muted-foreground">
                                {label}
                            </p>
                            <p className="mt-2 text-xl font-semibold">
                                {value}
                            </p>
                        </div>
                    ))}
                </div>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted/50">
                            <tr>
                                <th className="p-4">Pay component</th>
                                <th className="p-4">Baseline</th>
                                <th className="p-4">Projected</th>
                                <th className="p-4">Difference</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {(
                                [
                                    'gross_minor',
                                    'deductions_minor',
                                    'net_minor',
                                ] as const
                            ).map((field) => (
                                <tr key={field}>
                                    <th className="p-4 font-medium">
                                        {field === 'gross_minor'
                                            ? 'Gross pay'
                                            : field === 'deductions_minor'
                                              ? 'Deductions'
                                              : 'Net pay'}
                                    </th>
                                    <td className="p-4">
                                        {money(
                                            result.baseline[field],
                                            result.currency,
                                        )}
                                    </td>
                                    <td className="p-4">
                                        {money(
                                            result.projected[field],
                                            result.currency,
                                        )}
                                    </td>
                                    <td className="p-4">
                                        {money(
                                            result.projected[field] -
                                                result.baseline[field],
                                            result.currency,
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <section className="grid gap-3 rounded-lg border p-5">
                    <h2 className="font-semibold">Model assumptions</h2>
                    <ul className="grid list-disc gap-2 pl-5 text-sm text-muted-foreground">
                        {result.assumptions.map((assumption) => (
                            <li key={assumption}>{assumption}</li>
                        ))}
                    </ul>
                    <p className="text-sm">
                        This saved scenario is an estimate for the baseline pay
                        period. It does not change actual payroll.
                    </p>
                </section>
            </div>
        </>
    );
}
ScenarioResult.layout = {
    breadcrumbs: [{ title: 'Workforce Digital Twin', href: workforce() }],
};
