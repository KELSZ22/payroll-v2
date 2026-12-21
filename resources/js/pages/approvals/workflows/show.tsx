import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { ApprovalsNav } from '@/features/approvals/components/approvals-nav';
import { WorkflowForm } from '@/features/approvals/components/workflow-form';
import { index as approvalsIndex } from '@/routes/approvals';
import {
    disable,
    index,
    publish,
    show,
    update,
} from '@/routes/approvals/workflows';
import type { ApprovalOption } from '@/types';

type WorkflowShow = {
    id: number;
    name: string;
    code: string;
    description: string | null;
    request_type: string;
    request_type_label: string;
    prevent_self_approval: boolean;
    require_separation_of_duties: boolean;
    is_active: boolean;
    department: { id: number; name: string; code: string } | null;
    versions: Array<{
        id: number;
        version: number;
        status: string;
        published_at: string | null;
        steps: Array<{
            id: number;
            name: string;
            position: number;
            completion_rule: string;
            conditions: Array<{
                field: string;
                operator: string;
                value: string | number | boolean;
            }> | null;
            deadline_hours: number | null;
            escalate_to_role: string | null;
            required_permission: string | null;
            prevent_self_approval: boolean;
            approvers: Array<{
                id: number;
                approver_type: string;
                user_id: number | null;
                role_name: string | null;
            }>;
        }>;
    }>;
};

type Props = {
    workflow: WorkflowShow;
    can: { update: boolean; publish: boolean; disable: boolean };
    requestTypes: ApprovalOption[];
    completionRules: ApprovalOption[];
    approverTypes: ApprovalOption[];
    operators: ApprovalOption[];
    roles: ApprovalOption[];
    permissions: string[];
    departments: Array<{ id: number; name: string; code: string }>;
    users: Array<{ id: number; name: string; email: string }>;
};

export default function ShowApprovalWorkflow({
    workflow,
    can,
    ...options
}: Props) {
    const draft = workflow.versions.find(
        (version) => version.status === 'draft',
    );
    const published = workflow.versions.find(
        (version) => version.status === 'published',
    );
    const editable = draft ?? published ?? workflow.versions[0];

    return (
        <>
            <Head title={workflow.name} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title={workflow.name}
                        description={`${workflow.code} · ${workflow.request_type_label}`}
                    />
                    <Badge variant="outline">
                        {workflow.is_active ? 'Active' : 'Disabled'}
                    </Badge>
                </div>
                <ApprovalsNav />

                <div className="flex flex-wrap gap-2">
                    {can.publish && draft && (
                        <Form {...publish.form(workflow.id)}>
                            {({ processing, errors }) => (
                                <div className="grid gap-2">
                                    <Button type="submit" disabled={processing}>
                                        Publish draft
                                    </Button>
                                    <InputError message={errors.version} />
                                    <InputError message={errors.steps} />
                                </div>
                            )}
                        </Form>
                    )}
                    {can.disable && workflow.is_active && (
                        <Form {...disable.form(workflow.id)}>
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    variant="outline"
                                    disabled={processing}
                                >
                                    Disable workflow
                                </Button>
                            )}
                        </Form>
                    )}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Versions</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {workflow.versions.map((version) => (
                            <p key={version.id}>
                                Version {version.version} · {version.status}
                                {version.published_at
                                    ? ` · ${version.published_at}`
                                    : ''}
                            </p>
                        ))}
                    </CardContent>
                </Card>

                {can.update && editable && (
                    <WorkflowForm
                        {...options}
                        action={update.form(workflow.id)}
                        submitLabel="Save draft"
                        lockIdentity
                        workflow={{
                            name: workflow.name,
                            request_type: workflow.request_type,
                            department_id: workflow.department?.id ?? null,
                            description: workflow.description,
                            prevent_self_approval:
                                workflow.prevent_self_approval,
                            require_separation_of_duties:
                                workflow.require_separation_of_duties,
                            steps: editable.steps,
                        }}
                    />
                )}
            </div>
        </>
    );
}

ShowApprovalWorkflow.layout = {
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
            title: 'Workflow',
            href: show(0),
        },
    ],
};
