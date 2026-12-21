import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { show } from '@/routes/departments';
import type { DepartmentTreeNode } from '@/types';

function StatusBadge({ status }: { status: DepartmentTreeNode['status'] }) {
    if (status === 'active') {
        return <Badge variant="secondary">Active</Badge>;
    }

    return (
        <Badge variant="outline" className="capitalize">
            {status}
        </Badge>
    );
}

function TreeNode({
    node,
    defaultOpen,
}: {
    node: DepartmentTreeNode;
    defaultOpen: boolean;
}) {
    const [open, setOpen] = useState(defaultOpen);
    const hasChildren = node.children.length > 0;

    return (
        <li>
            <div className="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-muted/60">
                {hasChildren ? (
                    <button
                        type="button"
                        className="text-muted-foreground"
                        onClick={() => setOpen((value) => !value)}
                        aria-expanded={open}
                        aria-label={
                            open ? 'Collapse department' : 'Expand department'
                        }
                    >
                        <ChevronRight
                            className={`size-4 transition-transform ${open ? 'rotate-90' : ''}`}
                        />
                    </button>
                ) : (
                    <span className="inline-block size-4" />
                )}
                <Link
                    href={show(node.id)}
                    className="flex min-w-0 flex-1 items-center justify-between gap-3"
                    prefetch
                >
                    <span className="truncate font-medium">
                        {node.name}{' '}
                        <span className="font-normal text-muted-foreground">
                            {node.code}
                        </span>
                    </span>
                    <span className="flex items-center gap-2 text-xs text-muted-foreground">
                        <span>{node.active_members_count} members</span>
                        <StatusBadge status={node.status} />
                    </span>
                </Link>
            </div>
            {hasChildren && open && (
                <ul className="ml-4 border-l pl-2">
                    {node.children.map((child) => (
                        <TreeNode
                            key={child.id}
                            node={child}
                            defaultOpen={child.depth < 2}
                        />
                    ))}
                </ul>
            )}
        </li>
    );
}

export function DepartmentTree({ tree }: { tree: DepartmentTreeNode[] }) {
    if (tree.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                No departments are visible in your current access scope.
            </p>
        );
    }

    return (
        <ul className="space-y-1">
            {tree.map((node) => (
                <TreeNode key={node.id} node={node} defaultOpen />
            ))}
        </ul>
    );
}
