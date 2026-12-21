import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { AnalyticsNav } from '@/features/analytics/components/analytics-nav';
import {
    PayrollField,
    PayrollPagination,
    selectClass,
} from '@/features/payroll/components/payroll-fields';
import type { Paginated } from '@/features/payroll/components/payroll-fields';
import { workforce } from '@/routes/analytics';
import { show, store } from '@/routes/analytics/scenarios';
import type { Scenario } from '@/types/analytics';

type Props = {
    asOf: string;
    workforce: {
        id: number;
        name: string;
        primary_count: number;
        secondary_count: number;
    }[];
    baselines: { id: number; name: string; currency: string }[];
    scenarios: Paginated<Scenario>;
    canCreate: boolean;
};
export default function WorkforceTwin({
    asOf,
    workforce: departments,
    baselines,
    scenarios,
    canCreate,
}: Props) {
    return (
        <>
            <Head title="Workforce Digital Twin" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Workforce Digital Twin"
                    description="Inspect dated department assignments and model payroll changes against a released pay period."
                />
                <AnalyticsNav />
                <Form
                    {...workforce.form()}
                    className="flex flex-wrap items-end gap-3"
                >
                    {({ errors, processing }) => (
                        <>
                            <PayrollField
                                id="as_of"
                                label="Assignment date"
                                error={errors.as_of}
                            >
                                <Input
                                    id="as_of"
                                    name="as_of"
                                    type="date"
                                    defaultValue={asOf}
                                    required
                                />
                            </PayrollField>
                            <Button variant="outline" disabled={processing}>
                                View workforce
                            </Button>
                        </>
                    )}
                </Form>
                <section className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    {departments.map((department) => (
                        <article
                            className="rounded-lg border p-4"
                            key={department.id}
                        >
                            <h2 className="font-medium">{department.name}</h2>
                            <dl className="mt-3 grid grid-cols-2 gap-3 text-sm">
                                <div>
                                    <dt className="text-muted-foreground">
                                        Primary assignments
                                    </dt>
                                    <dd className="text-xl font-semibold">
                                        {department.primary_count}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground">
                                        Secondary assignments
                                    </dt>
                                    <dd className="text-xl font-semibold">
                                        {department.secondary_count}
                                    </dd>
                                </div>
                            </dl>
                        </article>
                    ))}
                </section>
                <p className="text-sm text-muted-foreground">
                    Counts use assignment dates and recorded hire/end dates.
                    Secondary assignments can refer to the same people counted
                    in other departments. Access follows your current department
                    scope.
                </p>
                {canCreate && (
                    <section className="rounded-lg border p-5">
                        <h2 className="mb-4 text-lg font-semibold">
                            Save a staffing scenario
                        </h2>
                        <Form
                            {...store.form()}
                            className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <PayrollField
                                        id="name"
                                        label="Scenario name"
                                        error={errors.name}
                                    >
                                        <Input
                                            id="name"
                                            name="name"
                                            maxLength={255}
                                            required
                                        />
                                    </PayrollField>
                                    <PayrollField
                                        id="payroll_run_id"
                                        label="Released payroll baseline"
                                        error={errors.payroll_run_id}
                                    >
                                        <select
                                            id="payroll_run_id"
                                            name="payroll_run_id"
                                            className={selectClass}
                                            defaultValue=""
                                            required
                                        >
                                            <option value="" disabled>
                                                Select baseline
                                            </option>
                                            {baselines.map((run) => (
                                                <option
                                                    key={run.id}
                                                    value={run.id}
                                                >
                                                    {run.name} · {run.currency}
                                                </option>
                                            ))}
                                        </select>
                                    </PayrollField>
                                    <PayrollField
                                        id="headcount_delta"
                                        label="Headcount change"
                                        error={errors.headcount_delta}
                                    >
                                        <Input
                                            id="headcount_delta"
                                            name="headcount_delta"
                                            type="number"
                                            min={-1000}
                                            max={1000}
                                            step={1}
                                            defaultValue={0}
                                            required
                                        />
                                    </PayrollField>
                                    <PayrollField
                                        id="rate_change_percent"
                                        label="Hourly rate change (%)"
                                        error={errors.rate_change_percent}
                                    >
                                        <Input
                                            id="rate_change_percent"
                                            name="rate_change_percent"
                                            type="number"
                                            min={-50}
                                            max={100}
                                            step={1}
                                            defaultValue={0}
                                            required
                                        />
                                    </PayrollField>
                                    <PayrollField
                                        id="overtime_change_percent"
                                        label="Overtime minutes change (%)"
                                        error={errors.overtime_change_percent}
                                    >
                                        <Input
                                            id="overtime_change_percent"
                                            name="overtime_change_percent"
                                            type="number"
                                            min={-100}
                                            max={300}
                                            step={1}
                                            defaultValue={0}
                                            required
                                        />
                                    </PayrollField>
                                    <div className="flex items-end">
                                        <Button
                                            disabled={
                                                processing || !baselines.length
                                            }
                                        >
                                            Calculate and save scenario
                                        </Button>
                                    </div>
                                    <div className="grid gap-2 sm:col-span-2 lg:col-span-3">
                                        <InputError message={errors.scenario} />
                                        <p className="text-sm text-muted-foreground">
                                            Headcount changes scale the average
                                            cost of the simulated employee mix.
                                            Fixed adjustments remain unchanged
                                            per baseline employee. Scenarios do
                                            not change employees, pay rates,
                                            attendance, approvals, or payroll.
                                        </p>
                                        {!baselines.length && (
                                            <p className="text-sm text-muted-foreground">
                                                Release a payroll run before
                                                modelling a scenario.
                                            </p>
                                        )}
                                    </div>
                                </>
                            )}
                        </Form>
                    </section>
                )}
                <section className="grid gap-3">
                    <h2 className="text-lg font-semibold">Saved scenarios</h2>
                    {scenarios.data.map((scenario) => (
                        <Link
                            key={scenario.id}
                            href={show(scenario.id)}
                            className="rounded-lg border p-4 hover:bg-muted/40"
                        >
                            <p className="font-medium">{scenario.name}</p>
                            <p className="text-sm text-muted-foreground">
                                Baseline: {scenario.run.name} ·{' '}
                                {scenario.created_at.slice(0, 10)}
                            </p>
                        </Link>
                    ))}
                    {!scenarios.data.length && (
                        <p className="text-sm text-muted-foreground">
                            No saved scenarios available.
                        </p>
                    )}
                    <PayrollPagination page={scenarios} />
                </section>
            </div>
        </>
    );
}
WorkforceTwin.layout = {
    breadcrumbs: [{ title: 'Workforce Digital Twin', href: workforce() }],
};
