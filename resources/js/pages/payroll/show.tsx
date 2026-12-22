import { Form, Head, Link } from '@inertiajs/react';
import { RecordTable } from '@/components/record-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    money,
    PayrollField,
    selectClass,
} from '@/features/payroll/components/payroll-fields';
import type { PayrollEmployee } from '@/features/payroll/components/payroll-fields';
import { show as approvalShow } from '@/routes/approvals';
import {
    adjustment,
    calculate,
    cancel,
    finalize,
    index,
    release,
    removeAdjustment,
    show,
    submit,
} from '@/routes/payroll';
import { show as payslipShow } from '@/routes/payslips';
import { usePermissions } from '@/hooks/use-permissions';
import { replay as replayPayroll } from '@/routes/analytics';
import { index as anomalyIndex } from '@/routes/analytics/anomalies';
import type { PayrollRun } from '@/types/payroll';

type Props = {
    run: PayrollRun;
    entries: {
        id: number;
        employee: {
            first_name: string;
            last_name: string;
            employee_number: string;
        };
        gross_minor: number;
        deductions_minor: number;
        net_minor: number;
    }[];
    adjustments: {
        id: number;
        employee_name: string;
        kind: string;
        code: string;
        description: string;
        amount_minor: number;
    }[];
    employees: PayrollEmployee[];
    can: Record<
        'calculate' | 'submit' | 'finalize' | 'release' | 'cancel',
        boolean
    >;
};

function Errors({ errors }: { errors: Record<string, string> }) {
    return (
        <>
            {Object.entries(errors).map(([field, message]) => (
                <InputError key={field} message={message} />
            ))}
        </>
    );
}

export default function ShowPayroll({
    run,
    entries,
    adjustments,
    employees,
    can,
}: Props) {
    const { can: hasPermission } = usePermissions();
    const actions = [
        {
            key: 'calculate',
            visible: run.status === 'draft' && can.calculate,
            action: calculate.form(run.id),
            label: 'Calculate and freeze',
        },
        {
            key: 'finalize',
            visible:
                run.status === 'pending' &&
                run.approval_request?.status === 'approved' &&
                can.finalize,
            action: finalize.form(run.id),
            label: 'Finalize payroll',
        },
        {
            key: 'release',
            visible: run.status === 'finalized' && can.release,
            action: release.form(run.id),
            label: 'Release payslips',
        },
        {
            key: 'cancel',
            visible:
                ['draft', 'calculated', 'pending'].includes(run.status) &&
                can.cancel,
            action: cancel.form(run.id),
            label: 'Cancel run and free attendance',
        },
    ];
    return (
        <>
            <Head title={run.name} />
            <div className="workspace-page">
                <Heading
                    title={run.name}
                    description={`${run.department.name} · ${run.period_start.slice(0, 10)} – ${run.period_end.slice(0, 10)}`}
                />
                {hasPermission('reports.view') && (
                    <div className="flex flex-wrap gap-3 text-sm">
                        <Link
                            className="underline"
                            href={replayPayroll(run.id)}
                        >
                            Replay / compare snapshots
                        </Link>
                        <Link className="underline" href={anomalyIndex(run.id)}>
                            Anomaly checks
                        </Link>
                    </div>
                )}
                <div className="flex flex-wrap items-center gap-3">
                    <Badge variant="secondary">{run.status}</Badge>
                    <span className="text-sm text-muted-foreground">
                        Formula: {run.calculation_version ?? 'Not calculated'}
                    </span>
                    {run.approval_request && (
                        <Button asChild variant="outline" size="sm">
                            <Link href={approvalShow(run.approval_request.id)}>
                                Approval: {run.approval_request.status}
                            </Link>
                        </Button>
                    )}
                </div>
                <div className="grid gap-4 sm:grid-cols-3">
                    {[
                        ['Gross pay', run.gross_minor],
                        ['Deductions', run.deductions_minor],
                        ['Net pay', run.net_minor],
                    ].map(([label, amount]) => (
                        <div key={label} className="editor-panel">
                            <p className="text-sm text-muted-foreground">
                                {label}
                            </p>
                            <p className="mt-2 text-xl font-semibold tabular-nums">
                                {money(Number(amount), run.currency)}
                            </p>
                        </div>
                    ))}
                </div>
                <section className="editor-panel grid gap-3">
                    <h2 className="font-semibold">Calculation policy</h2>
                    <p className="text-sm text-muted-foreground">
                        Hourly pay uses approved daily minutes and the approved
                        rate effective on each work date. Regular pay and
                        overtime are rounded separately each day, half up to two
                        decimal places. Earnings and deductions are entered
                        below. This foundation does not automatically calculate
                        taxes or statutory contributions.
                    </p>
                    <p className="text-sm text-muted-foreground">
                        Calculating freezes the inputs and reserves attendance.
                        Cancel a run to correct its inputs; its original
                        snapshots remain available. Release makes payslips
                        visible to employees and records the release in this
                        system.
                    </p>
                </section>
                {run.status === 'draft' && can.calculate && (
                    <section className="editor-panel">
                        <h2 className="mb-4 text-lg font-semibold">
                            Add an earning or deduction
                        </h2>
                        <Form
                            {...adjustment.form(run.id)}
                            resetOnSuccess
                            className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <PayrollField
                                        id="employee_id"
                                        label="Employee"
                                        error={errors.employee_id}
                                    >
                                        <select
                                            className={selectClass}
                                            name="employee_id"
                                            id="employee_id"
                                            required
                                            defaultValue=""
                                        >
                                            <option value="" disabled>
                                                Select employee
                                            </option>
                                            {employees.map((employee) => (
                                                <option
                                                    key={employee.id}
                                                    value={employee.id}
                                                >
                                                    {employee.first_name}{' '}
                                                    {employee.last_name}
                                                </option>
                                            ))}
                                        </select>
                                    </PayrollField>
                                    <PayrollField
                                        id="kind"
                                        label="Type"
                                        error={errors.kind}
                                    >
                                        <select
                                            className={selectClass}
                                            id="kind"
                                            name="kind"
                                        >
                                            <option value="deduction">
                                                Deduction
                                            </option>
                                            <option value="earning">
                                                Additional earning
                                            </option>
                                        </select>
                                    </PayrollField>
                                    <PayrollField
                                        id="code"
                                        label="Unique employee adjustment code"
                                        error={errors.code}
                                    >
                                        <Input
                                            id="code"
                                            name="code"
                                            maxLength={50}
                                            pattern="[A-Za-z0-9_-]+"
                                            required
                                        />
                                    </PayrollField>
                                    <PayrollField
                                        id="description"
                                        label="Description / authorization reason"
                                        error={errors.description}
                                    >
                                        <Input
                                            id="description"
                                            name="description"
                                            maxLength={255}
                                            required
                                        />
                                    </PayrollField>
                                    <PayrollField
                                        id="amount"
                                        label={`Amount (${run.currency})`}
                                        error={errors.amount}
                                    >
                                        <Input
                                            id="amount"
                                            name="amount"
                                            type="number"
                                            step="0.01"
                                            min="0.01"
                                            max="99999999.99"
                                            required
                                        />
                                    </PayrollField>
                                    <div className="flex items-end">
                                        <Button disabled={processing}>
                                            Add adjustment
                                        </Button>
                                    </div>
                                    <Errors
                                        errors={Object.fromEntries(
                                            Object.entries(errors).filter(
                                                ([field]) =>
                                                    field === 'payroll',
                                            ),
                                        )}
                                    />
                                </>
                            )}
                        </Form>
                    </section>
                )}
                <section className="grid gap-3">
                    <h2 className="text-lg font-semibold">
                        Earnings and deductions
                    </h2>
                    {adjustments.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No additional earnings or deductions entered.
                        </p>
                    ) : (
                        <RecordTable>
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
                                        {[
                                            'Employee',
                                            'Code / reason',
                                            'Type',
                                            'Amount',
                                            '',
                                        ].map((label) => (
                                            <th key={label} className="p-3">
                                                {label}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {adjustments.map((item) => (
                                        <tr key={item.id}>
                                            <td className="p-3">
                                                {item.employee_name}
                                            </td>
                                            <td className="p-3">
                                                {item.code}
                                                <p className="text-muted-foreground">
                                                    {item.description}
                                                </p>
                                            </td>
                                            <td className="p-3">{item.kind}</td>
                                            <td className="p-3 text-right whitespace-nowrap">
                                                {money(
                                                    item.amount_minor,
                                                    run.currency,
                                                )}
                                            </td>
                                            <td className="p-3">
                                                {run.status === 'draft' &&
                                                    can.calculate && (
                                                        <Form
                                                            {...removeAdjustment.form(
                                                                {
                                                                    payrollRun:
                                                                        run.id,
                                                                    adjustment:
                                                                        item.id,
                                                                },
                                                            )}
                                                        >
                                                            {({
                                                                errors,
                                                                processing,
                                                            }) => (
                                                                <>
                                                                    <Button
                                                                        variant="outline"
                                                                        size="sm"
                                                                        disabled={
                                                                            processing
                                                                        }
                                                                    >
                                                                        Remove
                                                                    </Button>
                                                                    <Errors
                                                                        errors={
                                                                            errors
                                                                        }
                                                                    />
                                                                </>
                                                            )}
                                                        </Form>
                                                    )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </RecordTable>
                    )}
                </section>
                <section className="grid gap-3">
                    <h2 className="text-lg font-semibold">
                        Calculated employee results
                    </h2>
                    {entries.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Calculate the run to see employee results.
                        </p>
                    ) : (
                        <RecordTable>
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
                                        {[
                                            'Employee',
                                            'Gross',
                                            'Deductions',
                                            'Net',
                                            'Details',
                                        ].map((label) => (
                                            <th key={label} className="p-3">
                                                {label}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {entries.map((entry) => (
                                        <tr key={entry.id}>
                                            <td className="p-3">
                                                {entry.employee.first_name}{' '}
                                                {entry.employee.last_name}
                                                <p className="text-muted-foreground">
                                                    {
                                                        entry.employee
                                                            .employee_number
                                                    }
                                                </p>
                                            </td>
                                            <td className="p-3 text-right whitespace-nowrap">
                                                {money(
                                                    entry.gross_minor,
                                                    run.currency,
                                                )}
                                            </td>
                                            <td className="p-3 text-right whitespace-nowrap">
                                                {money(
                                                    entry.deductions_minor,
                                                    run.currency,
                                                )}
                                            </td>
                                            <td className="p-3 text-right whitespace-nowrap">
                                                {money(
                                                    entry.net_minor,
                                                    run.currency,
                                                )}
                                            </td>
                                            <td className="p-3">
                                                <Link
                                                    className="underline"
                                                    href={payslipShow(entry.id)}
                                                >
                                                    View{' '}
                                                    {run.status === 'released'
                                                        ? 'payslip'
                                                        : 'calculation'}
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </RecordTable>
                    )}
                </section>
                {can.submit &&
                    (run.status === 'calculated' ||
                        (run.status === 'pending' &&
                            run.approval_request?.status === 'rejected')) && (
                        <Form
                            {...submit.form(run.id)}
                            className="editor-panel grid gap-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <label className="flex items-start gap-3 text-sm">
                                        <input
                                            className="mt-1"
                                            type="checkbox"
                                            name="policies_reviewed"
                                            value="1"
                                            required
                                        />
                                        <span>
                                            I have reviewed the pay period,
                                            hourly rates, overtime policy, and
                                            all required deductions for this
                                            run.
                                        </span>
                                    </label>
                                    <Errors errors={errors} />
                                    <Button
                                        className="w-fit"
                                        disabled={processing}
                                    >
                                        {run.approval_request?.status ===
                                        'rejected'
                                            ? 'Resubmit frozen run'
                                            : 'Submit for approval'}
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                <div className="flex flex-wrap items-start gap-3">
                    {actions
                        .filter((action) => action.visible)
                        .map((action) => (
                            <Form key={action.key} {...action.action}>
                                {({ errors, processing }) => (
                                    <div className="grid max-w-sm gap-2">
                                        <Button
                                            variant={
                                                action.key === 'cancel'
                                                    ? 'outline'
                                                    : 'default'
                                            }
                                            disabled={processing}
                                        >
                                            {action.label}
                                        </Button>
                                        <Errors errors={errors} />
                                    </div>
                                )}
                            </Form>
                        ))}
                </div>
            </div>
        </>
    );
}
ShowPayroll.layout = ({ run }: Props) => ({
    breadcrumbs: [
        { title: 'Payroll', href: index() },
        { title: run.name, href: show(run.id) },
    ],
});
