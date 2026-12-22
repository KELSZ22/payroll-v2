import { ModuleTabs } from '@/components/module-tabs';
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
    return <ModuleTabs label="Access control" items={items} />;
}
