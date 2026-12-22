import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import { RecordTable } from '@/components/record-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { StatusLabel } from '@/components/status-label';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    PayrollField,
    PayrollPagination,
    selectClass,
} from '@/features/payroll/components/payroll-fields';
import type {
    Paginated,
    PayrollEmployee,
} from '@/features/payroll/components/payroll-fields';
import { approve, index, store, update } from '@/routes/compensation';

type Rate = {
    employee_id: number;
    can_update: boolean;
    id: number;
    employee_name: string;
    effective_on: string;
    currency: string;
    hourly_rate: string;
    overtime_multiplier_bps: number;
    status: string;
    reason: string;
    can_approve: boolean;
};
type Props = {
    rates: Paginated<Rate>;
    employees: PayrollEmployee[];
    can: { create: boolean };
};

export default function Compensation({ rates, employees, can }: Props) {
    const [editing, setEditing] = useState<Rate | null>(null);
    return (
        <>
            <Head title="Compensation" />
            <div className="workspace-page">
                <Heading
                    title="Compensation"
                    description="Approved hourly rates are preserved. Record a new effective date for a rate change."
                />
                {(can.create || editing) && (
                    <details
                        className="entry-disclosure"
                        open={editing ? true : undefined}
                    >
                        <summary>
                            {editing
                                ? 'Correct pending rate'
                                : 'Propose an hourly rate'}
                        </summary>
                        <div className="border-t p-5 sm:p-6">
                            <Form
                                key={editing?.id ?? 'new'}
                                {...(editing
                                    ? update.form(editing.id)
                                    : store.form())}
                                onSuccess={() => setEditing(null)}
                                resetOnSuccess
                                transform={(data) => ({
                                    ...data,
                                    overtime_multiplier_bps: Math.round(
                                        Number(data.overtime_multiplier) *
                                            10000,
                                    ),
                                })}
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
                                                defaultValue={
                                                    editing?.employee_id ?? ''
                                                }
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
                                            id="effective_on"
                                            label="Effective date"
                                            error={errors.effective_on}
                                        >
                                            <Input
                                                id="effective_on"
                                                name="effective_on"
                                                defaultValue={
                                                    editing?.effective_on ??
                                                    undefined
                                                }
                                                type="date"
                                                required
                                            />
                                        </PayrollField>
                                        <PayrollField
                                            id="currency"
                                            label="Currency (three-letter code)"
                                            error={errors.currency}
                                        >
                                            <Input
                                                id="currency"
                                                name="currency"
                                                defaultValue={
                                                    editing?.currency ??
                                                    undefined
                                                }
                                                placeholder="USD"
                                                pattern="[A-Z]{3}"
                                                minLength={3}
                                                maxLength={3}
                                                required
                                            />
                                        </PayrollField>
                                        <PayrollField
                                            id="hourly_rate"
                                            label="Hourly rate (two decimal places)"
                                            error={errors.hourly_rate}
                                        >
                                            <Input
                                                id="hourly_rate"
                                                name="hourly_rate"
                                                defaultValue={
                                                    editing?.hourly_rate ??
                                                    undefined
                                                }
                                                type="number"
                                                step="0.01"
                                                min="0.01"
                                                max="100000"
                                                required
                                            />
                                        </PayrollField>
                                        <PayrollField
                                            id="overtime_multiplier"
                                            label="Overtime pay multiplier"
                                            error={
                                                errors.overtime_multiplier_bps
                                            }
                                        >
                                            <Input
                                                id="overtime_multiplier"
                                                name="overtime_multiplier"
                                                defaultValue={
                                                    editing
                                                        ? editing.overtime_multiplier_bps /
                                                          10000
                                                        : undefined
                                                }
                                                type="number"
                                                min={1}
                                                max={5}
                                                step="0.0001"
                                                required
                                                placeholder="Enter your approved policy"
                                            />
                                        </PayrollField>
                                        <PayrollField
                                            id="reason"
                                            label="Reason"
                                            error={errors.reason}
                                        >
                                            <Input
                                                id="reason"
                                                name="reason"
                                                defaultValue={
                                                    editing?.reason ?? undefined
                                                }
                                                maxLength={255}
                                                required
                                            />
                                        </PayrollField>
                                        <div className="grid gap-3 sm:col-span-2 lg:col-span-3">
                                            <p className="text-sm text-muted-foreground">
                                                Amounts use two decimal places.
                                                Overtime requires an explicit
                                                company multiplier. A different
                                                authorized person must approve
                                                the rate.
                                            </p>
                                            <Button
                                                className="w-fit"
                                                disabled={processing}
                                            >
                                                {editing
                                                    ? 'Save pending rate'
                                                    : 'Propose rate'}
                                            </Button>
                                            {editing && (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    className="w-fit"
                                                    onClick={() =>
                                                        setEditing(null)
                                                    }
                                                >
                                                    Cancel correction
                                                </Button>
                                            )}
                                            <InputError
                                                message={errors.compensation}
                                            />
                                        </div>
                                    </>
                                )}
                            </Form>
                        </div>
                    </details>
                )}
                <section
                    aria-label="Compensation rates"
                    className="grid min-w-0 gap-3"
                >
                    <div className="flex items-baseline justify-between gap-3">
                        <h2 className="text-base font-semibold">
                            Compensation rates
                        </h2>
                        <span className="text-sm text-muted-foreground tabular-nums">
                            {rates.total} records
                        </span>
                    </div>
                    <RecordTable>
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/50">
                                <tr>
                                    {[
                                        'Employee',
                                        'Effective date',
                                        'Hourly rate',
                                        'Overtime',
                                        'Status',
                                        'Review',
                                    ].map((label) => (
                                        <th key={label} className="p-3">
                                            {label}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {rates.data.map((rate) => (
                                    <tr key={rate.id}>
                                        <td className="p-3">
                                            {rate.employee_name}
                                            <p className="text-muted-foreground">
                                                {rate.reason}
                                            </p>
                                        </td>
                                        <td className="p-3">
                                            {rate.effective_on}
                                        </td>
                                        <td className="p-3">
                                            {rate.currency} {rate.hourly_rate}
                                        </td>
                                        <td className="p-3">
                                            {rate.overtime_multiplier_bps /
                                                10000}
                                            ×
                                        </td>
                                        <td className="p-3">
                                            <StatusLabel status={rate.status} />
                                        </td>
                                        <td className="p-3">
                                            {rate.can_update && (
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        setEditing(rate)
                                                    }
                                                >
                                                    Correct
                                                </Button>
                                            )}
                                            {rate.can_approve && (
                                                <Form
                                                    {...approve.form(rate.id)}
                                                >
                                                    {({
                                                        errors,
                                                        processing,
                                                    }) => (
                                                        <>
                                                            <Button
                                                                size="sm"
                                                                disabled={
                                                                    processing
                                                                }
                                                            >
                                                                Approve
                                                            </Button>
                                                            <InputError
                                                                message={
                                                                    errors.compensation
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
                        {rates.data.length === 0 && (
                            <p className="p-8 text-center text-sm text-muted-foreground">
                                No compensation rates available.
                            </p>
                        )}
                    </RecordTable>
                </section>
                <PayrollPagination page={rates} />
            </div>
        </>
    );
}
Compensation.layout = {
    breadcrumbs: [{ title: 'Compensation', href: index() }],
};
