import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { EmployeeForm } from '@/features/employees/components/employee-form';
import { edit, index, show, update } from '@/routes/employees';
import type { EmployeeProfile } from '@/types/employees';

type Props = { employee: EmployeeProfile };

export default function EditEmployee({ employee }: Props) {
    return (
        <>
            <Head title={`Edit ${employee.full_name}`} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title={`Edit ${employee.full_name}`}
                    description="Update employment details and record the reason for the change."
                />
                <EmployeeForm
                    action={update.form(employee.id)}
                    employee={employee}
                />
            </div>
        </>
    );
}

EditEmployee.layout = ({ employee }: Props) => ({
    breadcrumbs: [
        { title: 'Employees', href: index() },
        { title: employee.full_name, href: show(employee.id) },
        { title: 'Edit', href: edit(employee.id) },
    ],
});
