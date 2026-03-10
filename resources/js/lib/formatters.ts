export function formatCurrency(amount: number | null | undefined): string {
    if (amount === null || amount === undefined) {
        return 'TZS 0';
    }
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'TZS',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(amount);
}

export function formatPercentage(percentage: number | null | undefined): string {
    if (percentage === null || percentage === undefined) {
        return '0.00%';
    }
    return new Intl.NumberFormat('en-US', {
        style: 'percent',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(percentage / 100);
}

export function formatNumber(number: number | null | undefined, decimals: number = 0): string {
    if (number === null || number === undefined) {
        return '0';
    }
    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    }).format(number);
}

export function formatDate(date: string | Date): string {
    if (!date) return '';
    const dateObj = typeof date === 'string' ? new Date(date) : date;
    return dateObj.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}
