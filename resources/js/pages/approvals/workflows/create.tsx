import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { ApprovalsNav } from '@/features/approvals/components/approvals-nav';
import { WorkflowForm } from '@/features/approvals/components/workflow-form';
import { index as approvalsIndex } from '@/routes/approvals';
import { create, index, store } from '@/routes/approvals/workflows';
import type { ApprovalOption } from '@/types';

type Props = {
    requestTypes: ApprovalOption[];
    completionRules: ApprovalOption[];
    approverTypes: ApprovalOption[];
    operators: ApprovalOption[];
    roles: ApprovalOption[];
    permissions: string[];
    departments: Array<{ id: number; name: string; code: string }>;
    users: Array<{ id: number; name: string; email: string }>;
};

export default function CreateApprovalWorkflow(props: Props) {
    return (
        <>
            <Head title="Create workflow" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Create workflow"
                    description="Draft the stages, approvers, conditions, and separation-of-duties rules."
                />
                <ApprovalsNav />
                <WorkflowForm
                    {...props}
                    action={store.form()}
                    submitLabel="Save draft"
                />
            </div>
        </>
    );
}

CreateApprovalWorkflow.layout = {
    breadcrumbs: [
        {
            title: 'Approvals',
            href: approvalsIndex(),
        },
        {
            title: 'Workflows',
            href: index(),
        },
        {
            title: 'Create',
            href: create(),
        },
    ],
};
