import { ModuleTabs } from '@/components/module-tabs';
import { usePermissions } from '@/hooks/use-permissions';
import { history, index, pending } from '@/routes/approvals';
import { index as delegationsIndex } from '@/routes/approvals/delegations';
import { index as workflowsIndex } from '@/routes/approvals/workflows';

export function ApprovalsNav() {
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

    return <ModuleTabs label="Approvals" items={items} />;
}
