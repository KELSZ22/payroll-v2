import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { DepartmentForm } from '@/features/departments/components/department-form';
import { create, index, store } from '@/routes/departments';
import type { DepartmentParentOption } from '@/types';

type Props = {
    parents: DepartmentParentOption[];
    statuses: Array<{ value: string; label: string }>;
};

export default function CreateDepartment({ parents, statuses }: Props) {
    return (
        <>
            <Head title="Create department" />
            <div className="workspace-page">
                <Heading
                    title="Create department"
                    description="Add a department to the company hierarchy."
                />
                <DepartmentForm
                    action={store.form()}
                    parents={parents}
                    statuses={statuses}
                    submitLabel="Create department"
                />
            </div>
        </>
    );
}

CreateDepartment.layout = {
    breadcrumbs: [
        {
            title: 'Departments',
            href: index(),
        },
        {
            title: 'Create',
            href: create(),
        },
    ],
};
