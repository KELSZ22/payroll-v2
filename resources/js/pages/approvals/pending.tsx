import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { ApprovalRequestList } from '@/features/approvals/components/approval-request-list';
import { ApprovalsNav } from '@/features/approvals/components/approvals-nav';
import { index, pending } from '@/routes/approvals';
import type { ApprovalListItem, Paginated } from '@/types';

type Props = {
    requests: Paginated<ApprovalListItem>;
};

export default function PendingApprovals({ requests }: Props) {
    return (
        <>
            <Head title="Pending approvals" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Pending approvals"
                    description="Review requests currently assigned to you."
                />
                <ApprovalsNav />
                <Card>
                    <CardHeader>
                        <CardTitle>Awaiting your decision</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ApprovalRequestList
                            requests={requests.data}
                            emptyMessage="No requests are waiting for your decision."
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

PendingApprovals.layout = {
    breadcrumbs: [
        {
            title: 'Approvals',
            href: index(),
        },
        {
            title: 'Pending',
            href: pending(),
        },
    ],
};
