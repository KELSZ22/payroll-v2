import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import { index as accessControlIndex } from '@/routes/access-control';
import { index as assignmentsIndex } from '@/routes/access-control/assignments';
import { index as permissionsIndex } from '@/routes/access-control/permissions';
import { index as rolesIndex } from '@/routes/access-control/roles';
import { index as scopesIndex } from '@/routes/access-control/scopes';

const items = [
    { title: 'Overview', href: accessControlIndex() },
    { title: 'Roles', href: rolesIndex() },
    { title: 'Permissions', href: permissionsIndex() },
    { title: 'Assignments', href: assignmentsIndex() },
    { title: 'Scopes', href: scopesIndex() },
];

export function AccessControlNav() {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <nav
            className="mb-6 flex flex-wrap gap-2"
            aria-label="Access control"
        >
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
