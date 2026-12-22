import { Link } from '@inertiajs/react';
import {
    Building2,
    ClipboardCheck,
    LayoutGrid,
    Shield,
    Users,
    ChartNoAxesCombined,
    Clock,
    Wallet,
    ReceiptText,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePermissions } from '@/hooks/use-permissions';
import { dashboard } from '@/routes';
import { index as accessControlIndex } from '@/routes/access-control';
import { index as approvalsIndex } from '@/routes/approvals';
import { index as departmentsIndex } from '@/routes/departments';
import { index as employeesIndex } from '@/routes/employees';
import { index as attendanceIndex } from '@/routes/attendance';
import { index as compensationIndex } from '@/routes/compensation';
import { index as payrollIndex } from '@/routes/payroll';
import { index as payslipsIndex } from '@/routes/payslips';
import { index as analyticsIndex } from '@/routes/analytics';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { canAny } = usePermissions();

    const mainNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
        ...(canAny(['departments.view'])
            ? [
                  {
                      title: 'Departments',
                      href: departmentsIndex(),
                      icon: Building2,
                  },
              ]
            : []),
        ...(canAny(['employees.view'])
            ? [{ title: 'Employees', href: employeesIndex(), icon: Users }]
            : []),
        ...(canAny(['attendance.view'])
            ? [{ title: 'Attendance', href: attendanceIndex(), icon: Clock }]
            : []),
        ...(canAny(['compensation.view'])
            ? [
                  {
                      title: 'Compensation',
                      href: compensationIndex(),
                      icon: Wallet,
                  },
              ]
            : []),
        ...(canAny(['payroll.view'])
            ? [{ title: 'Payroll', href: payrollIndex(), icon: ReceiptText }]
            : []),
        { title: 'My payslips', href: payslipsIndex(), icon: ReceiptText },
        ...(canAny(['reports.view']) && canAny(['payroll.view'])
            ? [
                  {
                      title: 'Payroll insights',
                      href: analyticsIndex(),
                      icon: ChartNoAxesCombined,
                  },
              ]
            : []),
        ...(canAny(['approvals.view', 'approvals.create'])
            ? [
                  {
                      title: 'Approvals',
                      href: approvalsIndex(),
                      icon: ClipboardCheck,
                  },
              ]
            : []),
        ...(canAny(['roles.view', 'permissions.view'])
            ? [
                  {
                      title: 'Access Control',
                      href: accessControlIndex(),
                      icon: Shield,
                  },
              ]
            : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader className="px-4 pt-5 pb-3">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {[
                    { label: 'Workspace', titles: ['Dashboard', 'Approvals'] },
                    {
                        label: 'People',
                        titles: ['Employees', 'Departments', 'Attendance'],
                    },
                    {
                        label: 'Pay & reporting',
                        titles: [
                            'Payroll',
                            'Compensation',
                            'My payslips',
                            'Payroll insights',
                        ],
                    },
                    { label: 'Administration', titles: ['Access Control'] },
                ].map((group) => {
                    const items = group.titles.flatMap((title) =>
                        mainNavItems.filter((item) => item.title === title),
                    );
                    return items.length > 0 ? (
                        <NavMain
                            key={group.label}
                            label={group.label}
                            items={items}
                        />
                    ) : null;
                })}
            </SidebarContent>

            <SidebarFooter className="border-t border-sidebar-border p-3">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
