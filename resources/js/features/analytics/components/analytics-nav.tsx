import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { index, timeline, workforce } from '@/routes/analytics';

export function AnalyticsNav() {
    return (
        <nav aria-label="Payroll insights" className="flex flex-wrap gap-2">
            <Button asChild variant="outline" size="sm">
                <Link href={index()}>Department analytics</Link>
            </Button>
            <Button asChild variant="outline" size="sm">
                <Link href={timeline()}>Payroll Time Machine</Link>
            </Button>
            <Button asChild variant="outline" size="sm">
                <Link href={workforce()}>Workforce Digital Twin</Link>
            </Button>
        </nav>
    );
}
