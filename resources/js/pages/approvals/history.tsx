import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { ApprovalRequestList } from '@/features/approvals/components/approval-request-list';
import { ApprovalsNav } from '@/features/approvals/components/approvals-nav';
import { history, index } from '@/routes/approvals';
import type { ApprovalListItem, Paginated } from '@/types';

type Props = {
    requests: Paginated<ApprovalListItem>;
};

export default function ApprovalHistory({ requests }: Props) {
    return (
        <>
            <Head title="Approval history" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Approval history"
                    description="Review completed requests in your access scope."
                />
                <ApprovalsNav />
                <Card>
                    <CardHeader>
                        <CardTitle>Completed requests</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ApprovalRequestList
                            requests={requests.data}
                            emptyMessage="No completed approval requests are available."
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

ApprovalHistory.layout = {
    breadcrumbs: [
        {
            title: 'Approvals',
            href: index(),
        },
        {
            title: 'History',
            href: history(),
        },
    ],
};
