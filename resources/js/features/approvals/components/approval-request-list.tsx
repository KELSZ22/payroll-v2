import { Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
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
                <div
                    key={approvalRequest.id}
                    className="flex items-center justify-between gap-3 border-b pb-3 last:border-0"
                >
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
                        <Badge variant="outline" className="capitalize">
                            {approvalRequest.status}
                        </Badge>
                        <Button variant="outline" size="sm" asChild>
                            <Link href={show(approvalRequest.id)}>Open</Link>
                        </Button>
                    </div>
                </div>
            ))}
        </div>
    );
}
