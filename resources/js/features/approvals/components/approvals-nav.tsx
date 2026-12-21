import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { usePermissions } from '@/hooks/use-permissions';
import { cn, toUrl } from '@/lib/utils';
import { history, index, pending } from '@/routes/approvals';
import { index as delegationsIndex } from '@/routes/approvals/delegations';
import { index as workflowsIndex } from '@/routes/approvals/workflows';

export function ApprovalsNav() {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const { can } = usePermissions();

    const items = [
        { title: 'My requests', href: index() },
        { title: 'Pending', href: pending() },
        { title: 'History', href: history() },
        { title: 'Workflows', href: workflowsIndex() },
        ...(can('approvals.delegate') || can('approvals.view')
            ? [{ title: 'Delegations', href: delegationsIndex() }]
            : []),
    ];

    return (
        <nav className="mb-6 flex flex-wrap gap-2" aria-label="Approvals">
            {items.map((item) => (
                <Button
                    key={toUrl(item.href)}
                    size="sm"
                    variant="ghost"
                    asChild
                    className={cn({
                        'bg-muted': isCurrentOrParentUrl(item.href),
                    })}
                >
                    <Link href={item.href}>{item.title}</Link>
                </Button>
            ))}
        </nav>
    );
}
