import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { ApprovalsNav } from '@/features/approvals/components/approvals-nav';
import { approve, index, reject, resubmit, show } from '@/routes/approvals';

type Step = {
    id: number;
    name: string;
    position: number;
    status: string;
    completion_rule: string;
    due_at: string | null;
    escalated_at: string | null;
    decisions: Array<{
        id: number;
        decision: string;
        comment: string | null;
        actor: string;
        created_at: string | null;
    }>;
};

type Props = {
    approvalRequest: {
        id: number;
        title: string;
        summary: string | null;
        amount: string | null;
        status: string;
        request_type_label: string;
        submitted_at: string | null;
        completed_at: string | null;
        workflow: { name: string; code: string; version: number };
        requester: { name: string; email: string };
        department: { name: string; code: string } | null;
        steps: Step[];
        attachments: Array<{ id: number; original_name: string; size: number }>;
    };
    can: {
        approve: boolean;
        reject: boolean;
        resubmit: boolean;
    };
};

export default function ShowApprovalRequest({ approvalRequest, can }: Props) {
    return (
        <>
            <Head title={approvalRequest.title} />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title={approvalRequest.title}
                        description={`${approvalRequest.request_type_label} · ${approvalRequest.workflow.name} v${approvalRequest.workflow.version}`}
                    />
                    <Badge variant="outline" className="capitalize">
                        {approvalRequest.status}
                    </Badge>
                </div>
                <ApprovalsNav />

                <div className="grid gap-4 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]">
                    <Card>
                        <CardHeader>
                            <CardTitle>Request details</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            <p>
                                <span className="text-muted-foreground">
                                    Requester:{' '}
                                </span>
                                {approvalRequest.requester.name}
                            </p>
                            <p>
                                <span className="text-muted-foreground">
                                    Department:{' '}
                                </span>
                                {approvalRequest.department?.name ?? 'None'}
                            </p>
                            <p>
                                <span className="text-muted-foreground">
                                    Amount:{' '}
                                </span>
                                {approvalRequest.amount ?? '—'}
                            </p>
                            <p>
                                {approvalRequest.summary ??
                                    'No summary provided.'}
                            </p>
                            {approvalRequest.attachments.length > 0 && (
                                <ul className="list-disc pl-5">
                                    {approvalRequest.attachments.map(
                                        (attachment) => (
                                            <li key={attachment.id}>
                                                {attachment.original_name}
                                            </li>
                                        ),
                                    )}
                                </ul>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Decision</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {can.approve && (
                                <Form
                                    {...approve.form(approvalRequest.id)}
                                    className="space-y-4"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <div className="grid gap-2">
                                                <Label htmlFor="approve-comment">
                                                    Comment
                                                </Label>
                                                <textarea
                                                    id="approve-comment"
                                                    name="comment"
                                                    className="min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                                />
                                                <InputError
                                                    message={errors.comment}
                                                />
                                            </div>
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                Approve
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            )}
                            {can.reject && (
                                <Form
                                    {...reject.form(approvalRequest.id)}
                                    className="space-y-4"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <div className="grid gap-2">
                                                <Label htmlFor="reject-comment">
                                                    Rejection comment
                                                </Label>
                                                <textarea
                                                    id="reject-comment"
                                                    name="comment"
                                                    className="min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                                />
                                                <InputError
                                                    message={errors.comment}
                                                />
                                            </div>
                                            <Button
                                                type="submit"
                                                variant="destructive"
                                                disabled={processing}
                                            >
                                                Reject
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            )}
                            {!can.approve && !can.reject && (
                                <p className="text-sm text-muted-foreground">
                                    You cannot decide this request at the
                                    current step.
                                </p>
                            )}
                            {can.resubmit && (
                                <Form {...resubmit.form(approvalRequest.id)}>
                                    {({ processing }) => (
                                        <Button
                                            type="submit"
                                            variant="outline"
                                            disabled={processing}
                                        >
                                            Resubmit request
                                        </Button>
                                    )}
                                </Form>
                            )}
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Approval timeline</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {approvalRequest.steps.map((step) => (
                            <div
                                key={step.id}
                                className="border-b pb-4 last:border-0"
                            >
                                <div className="flex items-center justify-between gap-3">
                                    <p className="font-medium">
                                        {step.position}. {step.name}
                                    </p>
                                    <Badge
                                        variant="outline"
                                        className="capitalize"
                                    >
                                        {step.status}
                                    </Badge>
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    {step.completion_rule === 'all'
                                        ? 'All assigned approvers must decide'
                                        : 'Any assigned approver may decide'}
                                    {step.due_at ? ` · Due ${step.due_at}` : ''}
                                    {step.escalated_at ? ' · Escalated' : ''}
                                </p>
                                {step.decisions.map((decision) => (
                                    <p
                                        key={decision.id}
                                        className="mt-2 text-sm"
                                    >
                                        {decision.actor} {decision.decision}
                                        {decision.comment
                                            ? ` — ${decision.comment}`
                                            : ''}
                                    </p>
                                ))}
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

ShowApprovalRequest.layout = {
    breadcrumbs: [
        {
            title: 'Approvals',
            href: index(),
        },
        {
            title: 'Request',
            href: show(0),
        },
    ],
};
