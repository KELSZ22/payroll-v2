import { Link } from '@inertiajs/react';
import { StatusLabel } from '@/components/status-label';
import { Button } from '@/components/ui/button';
import { show } from '@/routes/approvals';
import type { ApprovalListItem } from '@/types';

type Props = {
    requests: ApprovalListItem[];
    emptyMessage: string;
};

export function ApprovalRequestList({ requests, emptyMessage }: Props) {
    if (requests.length === 0) {
        return <p className="text-sm text-muted-foreground">{emptyMessage}</p>;
    }

    return (
        <div className="space-y-3">
            {requests.map((approvalRequest) => (
                <div key={approvalRequest.id} className="record-list-item">
                    <div>
                        <p className="font-medium">{approvalRequest.title}</p>
                        <p className="text-sm text-muted-foreground">
                            {approvalRequest.request_type_label}
                            {approvalRequest.department
                                ? ` · ${approvalRequest.department.name}`
                                : ''}
                            {approvalRequest.requester
                                ? ` · ${approvalRequest.requester.name}`
                                : ''}
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <StatusLabel status={approvalRequest.status} />
                        <Button variant="outline" size="sm" asChild>
                            <Link href={show(approvalRequest.id)}>Open</Link>
                        </Button>
                    </div>
                </div>
            ))}
        </div>
    );
}
