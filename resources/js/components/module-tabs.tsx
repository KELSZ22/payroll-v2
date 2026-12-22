import { Link } from '@inertiajs/react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

export function ModuleTabs({
    label,
    items,
}: {
    label: string;
    items: Pick<NavItem, 'title' | 'href'>[];
}) {
    const { currentUrl } = useCurrentUrl();
    const path = (item: (typeof items)[number]) =>
        new URL(toUrl(item.href), 'http://localhost').pathname;
    const activeItem = items
        .filter(
            (item) =>
                currentUrl === path(item) ||
                currentUrl.startsWith(`${path(item)}/`),
        )
        .sort((first, second) => path(second).length - path(first).length)[0];

    return (
        <nav className="module-tabs" aria-label={label}>
            {items.map((item) => (
                <Link
                    key={toUrl(item.href)}
                    href={item.href}
                    className="module-tab"
                    aria-current={activeItem === item ? 'page' : undefined}
                >
                    {item.title}
                </Link>
            ))}
        </nav>
    );
}
