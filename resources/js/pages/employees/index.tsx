import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { selectClass } from '@/features/employees/components/employee-form';
import { create, index, show } from '@/routes/employees';
import type { EmployeeDepartment, EmployeeProfile } from '@/types/employees';

type Props = {
    employees: {
        data: EmployeeProfile[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    departments: EmployeeDepartment[];
    filters: { search?: string; status?: string; department_id?: string };
    can: { create: boolean };
};

export default function Employees({
    employees,
    departments,
    filters,
    can,
}: Props) {
    return (
        <>
            <Head title="Employees" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Employees"
                        description="Manage employee profiles and employment records."
                    />
                    {can.create && (
                        <Button asChild>
                            <Link href={create()}>Create employee</Link>
                        </Button>
                    )}
                </div>
                <Form
                    {...index.form()}
                    className="grid items-end gap-3 sm:grid-cols-4"
                >
                    <div className="grid gap-2">
                        <Label htmlFor="search">Search employees</Label>
                        <Input
                            id="search"
                            name="search"
                            defaultValue={filters.search}
                            placeholder="Name, email, or employee number"
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="filter-status">Status</Label>
                        <select
                            className={selectClass}
                            id="filter-status"
                            name="status"
                            defaultValue={filters.status ?? ''}
                        >
                            <option value="">All statuses</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="filter-department">Department</Label>
                        <select
                            className={selectClass}
                            id="filter-department"
                            name="department_id"
                            defaultValue={filters.department_id ?? ''}
                        >
                            <option value="">All departments</option>
                            {departments.map((department) => (
                                <option
                                    key={department.id}
                                    value={department.id}
                                >
                                    {department.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <Button variant="outline">Apply filters</Button>
                </Form>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted/50 text-muted-foreground">
                            <tr>
                                <th className="p-4">Employee</th>
                                <th className="p-4">Job title</th>
                                <th className="p-4">Status</th>
                                <th className="p-4">Hire date</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {employees.data.map((employee) => (
                                <tr key={employee.id}>
                                    <td className="p-4">
                                        <Link
                                            className="font-medium underline-offset-4 hover:underline"
                                            href={show(employee.id)}
                                        >
                                            {employee.full_name}
                                        </Link>
                                        <p className="text-muted-foreground">
                                            {employee.employee_number} ·{' '}
                                            {employee.email}
                                        </p>
                                    </td>
                                    <td className="p-4">
                                        {employee.job_title ?? '—'}
                                    </td>
                                    <td className="p-4">
                                        <Badge variant="secondary">
                                            {employee.status}
                                        </Badge>
                                    </td>
                                    <td className="p-4">
                                        {employee.hired_on ?? '—'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {employees.data.length === 0 && (
                        <p className="p-8 text-center text-sm text-muted-foreground">
                            No employees match your filters.
                        </p>
                    )}
                </div>
                <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
                    <p className="text-muted-foreground">
                        {employees.total} employees · Page{' '}
                        {employees.current_page} of {employees.last_page}
                    </p>
                    <div className="flex gap-2">
                        {employees.prev_page_url && (
                            <Button variant="outline" asChild>
                                <Link href={employees.prev_page_url}>
                                    Previous
                                </Link>
                            </Button>
                        )}
                        {employees.next_page_url && (
                            <Button variant="outline" asChild>
                                <Link href={employees.next_page_url}>Next</Link>
                            </Button>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

Employees.layout = { breadcrumbs: [{ title: 'Employees', href: index() }] };
