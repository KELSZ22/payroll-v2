const amountFormat = new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

export function dashboardMoney(minor: number, currency: string): string {
    return `${currency} ${amountFormat.format(minor / 100)}`;
}
