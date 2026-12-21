import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { EmployeeForm } from '@/features/employees/components/employee-form';
import { create, index, store } from '@/routes/employees';
import type { EmployeeDepartment } from '@/types/employees';

export default function CreateEmployee({
    departments,
}: {
    departments: EmployeeDepartment[];
}) {
    return (
        <>
            <Head title="Create employee" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Create employee"
                    description="Add a profile and primary department assignment."
                />
                <EmployeeForm action={store.form()} departments={departments} />
            </div>
        </>
    );
}

CreateEmployee.layout = {
    breadcrumbs: [
        { title: 'Employees', href: index() },
        { title: 'Create', href: create() },
    ],
};
