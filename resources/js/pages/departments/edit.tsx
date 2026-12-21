import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { DepartmentForm } from '@/features/departments/components/department-form';
import { edit, index, show, update } from '@/routes/departments';
import type { DepartmentFormValues, DepartmentParentOption } from '@/types';

type Props = {
    department: DepartmentFormValues & { id: number };
    parents: DepartmentParentOption[];
    statuses: Array<{ value: string; label: string }>;
};

export default function EditDepartment({
    department,
    parents,
    statuses,
}: Props) {
    return (
        <>
            <Head title={`Edit ${department.name}`} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title={`Edit ${department.name}`}
                    description="Update department details, parent placement, and status."
                />
                <DepartmentForm
                    action={update.form(department.id)}
                    parents={parents}
                    statuses={statuses}
                    department={department}
                    submitLabel="Save department"
                />
            </div>
        </>
    );
}

EditDepartment.layout = (props: Props) => ({
    breadcrumbs: [
        {
            title: 'Departments',
            href: index(),
        },
        {
            title: props.department.name,
            href: show(props.department.id),
        },
        {
            title: 'Edit',
            href: edit(props.department.id),
        },
    ],
});
