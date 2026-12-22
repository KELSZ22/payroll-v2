const labels: Record<string, string> = {
    draft: 'Draft',
    calculated: 'Calculated',
    pending: 'Awaiting approval',
    finalized: 'Finalized',
    released: 'Released',
    approved: 'Approved',
    rejected: 'Rejected',
    cancelled: 'Cancelled',
    active: 'Active',
    inactive: 'Inactive',
    archived: 'Archived',
};

export function StatusLabel({ status }: { status: string }) {
    const tone = ['released', 'approved', 'active'].includes(status)
        ? 'text-emerald-700 dark:text-emerald-400'
        : status === 'pending'
          ? 'text-amber-700 dark:text-amber-400'
          : status === 'rejected'
            ? 'text-destructive'
            : 'text-muted-foreground';

    return (
        <span
            className={`inline-flex items-center gap-2 text-xs font-medium whitespace-nowrap ${tone}`}
        >
            <span
                className="size-1.5 shrink-0 rounded-full bg-current"
                aria-hidden
            />
            {labels[status] ?? status}
        </span>
    );
}
