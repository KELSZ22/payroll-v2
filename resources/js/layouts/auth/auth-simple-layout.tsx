import { Link, usePage } from '@inertiajs/react';
import { Check, ReceiptText } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name } = usePage().props;

    return (
        <div className="grid min-h-svh bg-card lg:grid-cols-[0.9fr_1.1fr]">
            <aside className="hidden flex-col justify-between bg-[#163d38] p-12 text-[#edf5f0] lg:flex xl:p-16">
                <Link
                    href={home()}
                    className="flex w-fit items-center gap-3 text-lg font-semibold"
                >
                    <AppLogoIcon className="size-7" />
                    {name === 'Laravel' ? 'Payroll' : name}
                </Link>
                <div className="max-w-md space-y-8 py-16">
                    <ReceiptText
                        className="size-12 text-[#a3d3c3]"
                        strokeWidth={1.25}
                    />
                    <h2 className="text-4xl leading-tight font-medium tracking-tight xl:text-5xl">
                        A clear view of every pay period.
                    </h2>
                    <p className="max-w-sm text-base leading-7 text-[#bdd3cb]">
                        Keep employee records, time entries, and payroll
                        approvals together in your workspace.
                    </p>
                    <div className="flex flex-wrap gap-x-6 gap-y-3 text-sm text-[#bdd3cb]">
                        {['Prepare', 'Review', 'Release'].map((step) => (
                            <span
                                className="flex items-center gap-2"
                                key={step}
                            >
                                <Check className="size-4" />
                                {step}
                            </span>
                        ))}
                    </div>
                </div>
                <p className="text-sm text-[#9ebdb3]">
                    People and payroll, kept in order.
                </p>
            </aside>
            <main className="flex flex-col items-center justify-center px-6 py-12 sm:px-10">
                <div className="w-full max-w-sm space-y-8">
                    <Link
                        href={home()}
                        className="flex w-fit items-center gap-3 text-primary lg:hidden"
                    >
                        <AppLogoIcon className="size-7" />
                        <span className="font-semibold">
                            {name === 'Laravel' ? 'Payroll' : name}
                        </span>
                    </Link>
                    <header className="space-y-3">
                        <h1 className="text-3xl font-semibold tracking-tight">
                            {title}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {description}
                        </p>
                    </header>
                    {children}
                </div>
            </main>
        </div>
    );
}
