import { Form, Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowUpRight,
    Building2,
    CheckCheck,
    ClipboardCheck,
    Clock3,
    FileText,
    Plus,
    Users,
    Wallet,
} from 'lucide-react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { DashboardStatus } from '@/features/dashboard/components/dashboard-status';
import { AttendanceChart } from '@/features/dashboard/components/attendance-chart';
import { PayrollStages } from '@/features/dashboard/components/payroll-stages';
import { PayrollOverview } from '@/features/dashboard/components/payroll-overview';
import { dashboardMoney as money } from '@/features/dashboard/lib/format';
import { dashboard } from '@/routes';
import {
    index as approvalsIndex,
    pending as approvalsPending,
    show as approvalShow,
} from '@/routes/approvals';
import { index as attendanceIndex } from '@/routes/attendance';
import { index as departmentsIndex } from '@/routes/departments';
import {
    create as createEmployee,
    index as employeesIndex,
} from '@/routes/employees';
import { index as payrollIndex, show as payrollShow } from '@/routes/payroll';
import { index as payslipsIndex, show as payslipShow } from '@/routes/payslips';
import type { Auth } from '@/types';
import type { DashboardOverview } from '@/types/dashboard';

function hours(minutes: number): string {
    const whole = Math.floor(minutes / 60);
    return minutes % 60 === 0 ? `${whole}h` : `${whole}h ${minutes % 60}m`;
}
function EmptyMessage({
    title,
    description,
}: {
    title: string;
    description: string;
}) {
    return (
        <div className="grid gap-1.5 py-7">
            <p className="text-sm font-medium">{title}</p>
            <p className="max-w-sm text-sm leading-6 text-muted-foreground">
                {description}
            </p>
        </div>
    );
}
function PanelHeading({
    title,
    children,
}: {
    title: string;
    children?: ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-3">
            <h2 className="text-base font-semibold">{title}</h2>
            {children}
        </div>
    );
}

export default function Dashboard({
    overview,
}: {
    overview: DashboardOverview;
}) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const { attendance, approvals, workforce, payroll, requests, payslips } =
        overview;
    const metrics: {
        label: string;
        value: string | number;
        detail: string;
        icon: typeof Users;
        href?: ReturnType<typeof dashboard>;
    }[] = [];
    if (
        !overview.personal &&
        workforce?.active_employees !== null &&
        workforce?.active_employees !== undefined
    ) {
        metrics.push({
            label: 'Active employees',
            value: workforce.active_employees,
            detail: 'Current profiles in your scope',
            icon: Users,
            href: employeesIndex(),
        });
    }
    if (attendance) {
        metrics.push(
            overview.personal
                ? {
                      label: 'Approved hours',
                      value: hours(
                          attendance.regular_minutes +
                              attendance.overtime_minutes,
                      ),
                      detail: overview.month_label,
                      icon: Clock3,
                      href: attendanceIndex(),
                  }
                : {
                      label: 'Attendance to review',
                      value: attendance.pending,
                      detail: overview.month_label,
                      icon: Clock3,
                      href: attendanceIndex(),
                  },
        );
        if (overview.personal) {
            metrics.push({
                label: 'Pending attendance',
                value: attendance.pending,
                detail: overview.month_label,
                icon: ClipboardCheck,
                href: attendanceIndex(),
            });
        }
    }
    if (approvals) {
        metrics.push({
            label: 'Your approvals',
            value: approvals.pending,
            detail: 'Assigned to you · all dates',
            icon: ClipboardCheck,
            href: approvalsPending(),
        });
    } else if (requests) {
        metrics.push({
            label: 'Your pending requests',
            value: requests.pending,
            detail: 'All submission dates',
            icon: ClipboardCheck,
            href: approvalsIndex(),
        });
    }
    if (payroll && !overview.personal) {
        metrics.push({
            label: 'Open payroll runs',
            value: payroll.open,
            detail: overview.month_label,
            icon: Wallet,
            href: payrollIndex(),
        });
    } else if (
        !overview.personal &&
        workforce?.active_departments !== null &&
        workforce?.active_departments !== undefined
    ) {
        metrics.push({
            label: 'Active departments',
            value: workforce.active_departments,
            detail: 'Current departments in your scope',
            icon: Building2,
            href: departmentsIndex(),
        });
    } else if (overview.personal) {
        metrics.push({
            label: 'Released payslips',
            value: payslips.count,
            detail: overview.month_label,
            icon: FileText,
            href: payslipsIndex(),
        });
    }
    const updated = new Intl.DateTimeFormat('en', {
        hour: 'numeric',
        minute: '2-digit',
        timeZoneName: 'short',
    }).format(new Date(overview.updated_at));
    const queue = (
        <aside className="flex min-w-0 flex-col py-6 xl:border-l xl:pl-8">
            {approvals ? (
                <>
                    <PanelHeading title="Waiting for you">
                        <Link
                            href={approvalsPending()}
                            className="inline-flex items-center gap-1 text-xs font-medium hover:underline"
                        >
                            View queue
                            <ArrowUpRight className="size-3.5" />
                        </Link>
                    </PanelHeading>
                    <p className="mt-2 text-xs text-muted-foreground">
                        Assigned approval requests · all dates
                    </p>
                    {approvals.overdue > 0 && (
                        <p className="mt-4 text-sm font-medium text-amber-700 dark:text-amber-400">
                            {approvals.overdue}{' '}
                            {approvals.overdue === 1
                                ? 'request is'
                                : 'requests are'}{' '}
                            past the step deadline
                        </p>
                    )}
                    <div className="mt-3 divide-y">
                        {approvals.items.map((item) => (
                            <Link
                                key={item.id}
                                href={approvalShow(item.id)}
                                className="group flex flex-wrap items-start justify-between gap-4 py-4"
                            >
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-medium group-hover:underline">
                                        {item.title}
                                    </p>
                                    <p className="mt-1 text-xs leading-5 text-muted-foreground">
                                        {item.step} ·{' '}
                                        {item.department ?? 'Company-wide'}
                                    </p>
                                    {item.overdue && (
                                        <p className="mt-1 text-xs text-amber-700 dark:text-amber-400">
                                            Past deadline
                                        </p>
                                    )}
                                </div>
                                <ArrowUpRight className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                            </Link>
                        ))}
                    </div>
                    {!approvals.items.length && (
                        <div className="my-auto py-9">
                            <CheckCheck
                                className="mb-4 size-7 text-chart-2"
                                strokeWidth={1.6}
                            />
                            <EmptyMessage
                                title="No approvals waiting"
                                description="Requests assigned to your active approval steps will appear here."
                            />
                        </div>
                    )}
                </>
            ) : (
                <>
                    <PanelHeading
                        title={requests ? 'Your requests' : 'Your account'}
                    >
                        {requests && (
                            <Link
                                href={approvalsIndex()}
                                className="inline-flex items-center gap-1 text-xs font-medium hover:underline"
                            >
                                View all
                                <ArrowUpRight className="size-3.5" />
                            </Link>
                        )}
                    </PanelHeading>
                    <p className="mt-2 text-xs text-muted-foreground">
                        {requests
                            ? 'Your most recent submissions · all dates'
                            : auth.user.email}
                    </p>
                    <div className="mt-3 divide-y">
                        {requests?.recent.map((item) => (
                            <Link
                                key={item.id}
                                href={approvalShow(item.id)}
                                className="block py-4 hover:bg-muted/20"
                            >
                                <p className="truncate text-sm font-medium">
                                    {item.title}
                                </p>
                                <div className="mt-2 flex flex-wrap items-center justify-between gap-2">
                                    <span className="text-xs text-muted-foreground">
                                        {item.type}
                                    </span>
                                    <DashboardStatus status={item.status} />
                                </div>
                            </Link>
                        ))}
                    </div>
                    {!requests?.recent.length && (
                        <EmptyMessage
                            title={
                                requests
                                    ? 'No requests to show'
                                    : auth.user.name
                            }
                            description={
                                requests
                                    ? 'Your submitted requests and their current status will appear here.'
                                    : 'The navigation shows the tools available to your account.'
                            }
                        />
                    )}
                </>
            )}
        </aside>
    );
    return (
        <>
            <Head title="Dashboard" />
            <div className="workspace-page dashboard-workspace">
                <header className="flex flex-wrap items-end justify-between gap-5">
                    <div>
                        <p className="mb-2 text-xs font-medium text-muted-foreground">
                            {overview.scope_label}
                        </p>
                        <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                            {overview.personal
                                ? 'Your work, at a glance'
                                : 'Workforce overview'}
                        </h1>
                        <p className="mt-2 max-w-xl text-sm leading-6 text-muted-foreground">
                            {overview.personal
                                ? `${auth.user.name}, keep track of your time, requests, and payslips.`
                                : 'A clear view of payroll progress and the work waiting for you.'}
                        </p>
                    </div>
                    <Form
                        key={overview.month}
                        {...dashboard.form()}
                        options={{ preserveState: true, preserveScroll: true }}
                        className="flex w-full items-end gap-2 sm:w-auto"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid flex-1 gap-1.5 sm:flex-none">
                                    <Label
                                        htmlFor="dashboard-month"
                                        className="text-xs text-muted-foreground"
                                    >
                                        Reporting month
                                    </Label>
                                    <Input
                                        id="dashboard-month"
                                        name="month"
                                        type="month"
                                        min="2000-01"
                                        max="2100-12"
                                        defaultValue={overview.month}
                                        className="w-full sm:w-44"
                                        required
                                    />
                                    <InputError message={errors.month} />
                                </div>
                                <Button variant="outline" disabled={processing}>
                                    Apply
                                </Button>
                            </>
                        )}
                    </Form>
                </header>
                {metrics.length > 0 && (
                    <section
                        aria-label="Overview metrics"
                        className={`grid gap-6 border-b pb-6 ${metrics.length === 1 ? 'grid-cols-1' : metrics.length === 3 ? 'grid-cols-2 xl:grid-cols-3' : metrics.length >= 4 ? 'grid-cols-2 xl:grid-cols-4' : 'grid-cols-2'}`}
                    >
                        {metrics.map((metric) => (
                            <article key={metric.label} className="min-w-0">
                                <div className="flex items-center justify-between gap-3">
                                    <p className="min-h-8 text-xs leading-4 text-muted-foreground sm:min-h-0 sm:text-sm">
                                        {metric.label}
                                    </p>
                                    <metric.icon
                                        className="size-4 text-muted-foreground"
                                        strokeWidth={1.6}
                                        aria-hidden
                                    />
                                </div>
                                <div className="mt-3 text-3xl font-semibold tracking-tight tabular-nums">
                                    {metric.href ? (
                                        <Link
                                            href={metric.href}
                                            className="rounded-sm outline-offset-4 hover:text-chart-2 focus-visible:outline-2 focus-visible:outline-ring"
                                        >
                                            {metric.value}
                                        </Link>
                                    ) : (
                                        metric.value
                                    )}
                                </div>
                                <p className="mt-2 text-xs text-muted-foreground">
                                    {metric.detail}
                                </p>
                            </article>
                        ))}
                    </section>
                )}
                <div className="grid items-stretch gap-8 xl:grid-cols-[minmax(0,1.65fr)_minmax(300px,1fr)]">
                    {payroll && !overview.personal ? (
                        <PayrollOverview
                            payroll={payroll}
                            monthLabel={overview.month_label}
                            analytics={overview.actions.analytics}
                        />
                    ) : attendance ? (
                        <AttendanceChart
                            attendance={attendance}
                            monthLabel={overview.month_label}
                        />
                    ) : (
                        <section className="py-6">
                            <PanelHeading title="Your workspace" />
                            <EmptyMessage
                                title="Your workspace is ready"
                                description="Use the navigation to open the areas available to your account."
                            />
                        </section>
                    )}
                    {payroll && !overview.personal && attendance ? (
                        <AttendanceChart
                            divided
                            attendance={attendance}
                            monthLabel={overview.month_label}
                        />
                    ) : (
                        queue
                    )}
                </div>
                {payroll && !overview.personal && (
                    <div
                        className={`grid gap-8 border-t ${attendance ? 'xl:grid-cols-[minmax(0,1.65fr)_minmax(300px,1fr)]' : ''}`}
                    >
                        <PayrollStages
                            statuses={payroll.statuses}
                            monthLabel={overview.month_label}
                        />
                        {attendance && queue}
                    </div>
                )}
                {payroll && !overview.personal ? (
                    <section className="min-w-0 overflow-hidden border-t">
                        <div className="py-6">
                            <PanelHeading title="Recent payroll runs">
                                <Link
                                    href={payrollIndex()}
                                    className="inline-flex items-center gap-1 text-xs font-medium hover:underline"
                                >
                                    View all
                                    <ArrowUpRight className="size-3.5" />
                                </Link>
                            </PanelHeading>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Pay-period end in {overview.month_label}
                            </p>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[600px] text-left text-sm">
                                <thead className="border-y bg-muted/30 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="sticky left-0 z-10 bg-muted px-6 py-3 font-medium">
                                            Payroll run
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Department
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Period
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Status
                                        </th>
                                        <th className="px-6 py-3 text-right font-medium">
                                            Net pay
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {payroll.recent.map((run) => (
                                        <tr
                                            key={run.id}
                                            className="hover:bg-muted/20"
                                        >
                                            <td className="sticky left-0 z-10 w-40 max-w-40 min-w-40 bg-card px-6 py-4 sm:w-auto sm:max-w-64">
                                                <Link
                                                    className="block truncate font-medium hover:underline"
                                                    href={payrollShow(run.id)}
                                                    title={run.name}
                                                >
                                                    {run.name}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-4 text-muted-foreground">
                                                {run.department}
                                            </td>
                                            <td className="px-4 py-4 text-xs text-muted-foreground">
                                                {run.period_start} –{' '}
                                                {run.period_end}
                                            </td>
                                            <td className="px-4 py-4">
                                                <DashboardStatus
                                                    status={run.status}
                                                />
                                            </td>
                                            <td className="px-6 py-4 text-right font-medium whitespace-nowrap tabular-nums">
                                                {run.net_minor === null
                                                    ? 'Not calculated'
                                                    : money(
                                                          run.net_minor,
                                                          run.currency,
                                                      )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        {!payroll.recent.length && (
                            <div className="px-6">
                                <EmptyMessage
                                    title="No payroll runs for this month"
                                    description="Create a run or choose a different reporting month to see payroll activity."
                                />
                            </div>
                        )}
                    </section>
                ) : (
                    <section className="border-t py-6">
                        <PanelHeading title="Your payslips">
                            <Link
                                href={payslipsIndex()}
                                className="inline-flex items-center gap-1 text-xs font-medium hover:underline"
                            >
                                View all
                                <ArrowUpRight className="size-3.5" />
                            </Link>
                        </PanelHeading>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Released payroll · {overview.month_label}
                        </p>
                        <div className="mt-3 divide-y">
                            {payslips.recent.map((slip) => (
                                <Link
                                    key={slip.id}
                                    href={payslipShow(slip.id)}
                                    className="flex flex-wrap items-center justify-between gap-3 py-4"
                                >
                                    <div>
                                        <p className="text-sm font-medium">
                                            {slip.name}
                                        </p>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {slip.period_start} –{' '}
                                            {slip.period_end}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span className="font-semibold tabular-nums">
                                            {money(
                                                slip.net_minor,
                                                slip.currency,
                                            )}
                                        </span>
                                        <ArrowUpRight className="size-4 text-muted-foreground" />
                                    </div>
                                </Link>
                            ))}
                        </div>
                        {!payslips.recent.length && (
                            <EmptyMessage
                                title="No released payslips this month"
                                description="Payslips become available once your payroll run is released."
                            />
                        )}
                    </section>
                )}
                <footer className="flex flex-wrap items-center justify-between gap-4 border-t pt-5">
                    <div className="flex flex-wrap gap-2">
                        {overview.actions.record_attendance && (
                            <Button asChild variant="outline" size="sm">
                                <Link href={attendanceIndex()}>
                                    <Plus className="size-3.5" />
                                    Record attendance
                                </Link>
                            </Button>
                        )}
                        {overview.actions.create_employee && (
                            <Button asChild variant="outline" size="sm">
                                <Link href={createEmployee()}>
                                    <Users className="size-3.5" />
                                    Add employee
                                </Link>
                            </Button>
                        )}
                        {overview.actions.create_payroll && (
                            <Button asChild variant="outline" size="sm">
                                <Link href={payrollIndex()}>
                                    <Wallet className="size-3.5" />
                                    Create payroll run
                                </Link>
                            </Button>
                        )}
                    </div>
                    <p className="text-xs text-muted-foreground">
                        Updated{' '}
                        <time dateTime={overview.updated_at}>{updated}</time>
                    </p>
                </footer>
            </div>
        </>
    );
}
Dashboard.layout = { breadcrumbs: [{ title: 'Dashboard', href: dashboard() }] };
