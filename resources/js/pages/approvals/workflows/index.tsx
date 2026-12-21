import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { ApprovalsNav } from '@/features/approvals/components/approvals-nav';
import { index as approvalsIndex } from '@/routes/approvals';
import { create, index, show } from '@/routes/approvals/workflows';

type WorkflowListItem = {
    id: number;
    name: string;
    code: string;
    request_type_label: string;
    is_active: boolean;
    department: { id: number; name: string } | null;
    published_version: number | null;
    draft_version: number | null;
};

type Props = {
    workflows: WorkflowListItem[];
    can: { create: boolean };
};

export default function ApprovalWorkflowsIndex({ workflows, can }: Props) {
    return (
        <>
            <Head title="Approval workflows" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Approval workflows"
                        description="Configure sequential, parallel, and conditional approval chains."
                    />
                    {can.create && (
                        <Button asChild>
                            <Link href={create()}>Create workflow</Link>
                        </Button>
                    )}
                </div>
                <ApprovalsNav />
                <Card>
                    <CardHeader>
                        <CardTitle>Published and draft workflows</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {workflows.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No workflows have been configured.
                            </p>
                        ) : (
                            workflows.map((workflow) => (
                                <div
                                    key={workflow.id}
                                    className="flex items-center justify-between gap-3 border-b pb-3 last:border-0"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {workflow.name}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {workflow.code} ·{' '}
                                            {workflow.request_type_label}
                                            {workflow.department
                                                ? ` · ${workflow.department.name}`
                                                : ' · Company-wide'}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Badge variant="outline">
                                            {workflow.is_active
                                                ? `v${workflow.published_version ?? '—'}`
                                                : 'Disabled'}
                                        </Badge>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            asChild
                                        >
                                            <Link href={show(workflow.id)}>
                                                Open
                                            </Link>
                                        </Button>
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

ApprovalWorkflowsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Approvals',
            href: approvalsIndex(),
        },
        {
            title: 'Workflows',
            href: index(),
        },
    ],
};
