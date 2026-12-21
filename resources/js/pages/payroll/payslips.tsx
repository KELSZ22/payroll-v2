import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import {
    money,
    PayrollPagination,
} from '@/features/payroll/components/payroll-fields';
import type { Paginated } from '@/features/payroll/components/payroll-fields';
import { index, show } from '@/routes/payslips';
import type { PayrollRun } from '@/types/payroll';

type Props = {
    payslips: Paginated<{
        id: number;
        run: PayrollRun;
        net_minor: number;
        gross_minor: number;
        deductions_minor: number;
    }>;
};
export default function Payslips({ payslips }: Props) {
    return (
        <>
            <Head title="My payslips" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="My payslips"
                    description="Your payslips become available after payroll is released."
                />
                <div className="grid gap-3">
                    {payslips.data.map((entry) => (
                        <Link
                            key={entry.id}
                            href={show(entry.id)}
                            className="flex flex-wrap justify-between gap-3 rounded-lg border p-5 hover:bg-muted/50"
                        >
                            <div>
                                <p className="font-medium">{entry.run.name}</p>
                                <p className="text-sm text-muted-foreground">
                                    {entry.run.period_start.slice(0, 10)} –{' '}
                                    {entry.run.period_end.slice(0, 10)}
                                </p>
                            </div>
                            <p className="font-semibold tabular-nums">
                                {money(entry.net_minor, entry.run.currency)}
                            </p>
                        </Link>
                    ))}
                    {payslips.data.length === 0 && (
                        <p className="rounded-lg border p-8 text-center text-sm text-muted-foreground">
                            No released payslips available.
                        </p>
                    )}
                </div>
                <PayrollPagination page={payslips} />
            </div>
        </>
    );
}
Payslips.layout = { breadcrumbs: [{ title: 'My payslips', href: index() }] };
