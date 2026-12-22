import type { PropsWithChildren } from 'react';

export function RecordTable({
    children,
    label = 'Records',
}: PropsWithChildren<{ label?: string }>) {
    return (
        <div className="grid min-w-0 gap-2">
            <p className="text-xs text-muted-foreground sm:hidden">
                Scroll horizontally to view all columns.
            </p>
            <div
                className="record-table"
                role="region"
                aria-label={label}
                tabIndex={0}
            >
                {children}
            </div>
        </div>
    );
}
