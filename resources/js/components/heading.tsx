export default function Heading({
    title,
    description,
    variant = 'default',
}: {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
}) {
    return (
        <header
            className={variant === 'small' ? 'space-y-1.5' : 'page-heading'}
        >
            {variant === 'small' ? (
                <h2 className="text-base font-semibold">{title}</h2>
            ) : (
                <h1>{title}</h1>
            )}
            {description && (
                <p className="text-sm leading-6 text-muted-foreground">
                    {description}
                </p>
            )}
        </header>
    );
}
