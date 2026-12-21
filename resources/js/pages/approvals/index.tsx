import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { ApprovalRequestList } from '@/features/approvals/components/approval-request-list';
import { ApprovalsNav } from '@/features/approvals/components/approvals-nav';
import { create, index } from '@/routes/approvals';
import type { ApprovalListItem, Paginated } from '@/types';

type Props = {
    requests: Paginated<ApprovalListItem>;
    can: {
        create: boolean;
        manageWorkflows: boolean;
        delegate: boolean;
    };
};

export default function ApprovalsIndex({ requests, can }: Props) {
    return (
        <>
            <Head title="Approvals" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Approvals"
                        description="Submit requests and follow their approval progress."
                    />
                    {can.create && (
                        <Button asChild>
                            <Link href={create()}>New request</Link>
                        </Button>
                    )}
                </div>
                <ApprovalsNav />
                <Card>
                    <CardHeader>
                        <CardTitle>My requests</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ApprovalRequestList
                            requests={requests.data}
                            emptyMessage="You have not submitted any approval requests."
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

ApprovalsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Approvals',
            href: index(),
        },
    ],
};
