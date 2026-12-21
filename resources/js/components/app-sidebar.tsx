import { Link } from '@inertiajs/react';
import {
    BookOpen,
    Building2,
    ClipboardCheck,
    FolderGit2,
    LayoutGrid,
    Shield,
    Users,
    ChartNoAxesCombined,
    Clock,
    Wallet,
    ReceiptText,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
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

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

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
            <SidebarHeader>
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
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
