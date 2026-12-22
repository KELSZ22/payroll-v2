import { ModuleTabs } from '@/components/module-tabs';
import { index, timeline, workforce } from '@/routes/analytics';

const items = [
    { title: 'Department analytics', href: index() },
    { title: 'Payroll Time Machine', href: timeline() },
    { title: 'Workforce Digital Twin', href: workforce() },
];

export function AnalyticsNav() {
    return <ModuleTabs label="Payroll insights" items={items} />;
}
