const taka = new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 });

/** BDT, whole taka with thousand separators: ৳60,000 */
export function formatTaka(amount: number): string {
    return `৳${taka.format(Math.round(amount))}`;
}

export function formatNumber(value: number): string {
    return taka.format(value);
}

/** Short BDT for chart axes, in lakh: ৳3.5L, ৳80k */
export function formatTakaShort(amount: number): string {
    if (Math.abs(amount) >= 100_000) {
        return `৳${Number((amount / 100_000).toFixed(1))}L`;
    }

    if (Math.abs(amount) >= 1_000) {
        return `৳${Math.round(amount / 1_000)}k`;
    }

    return formatTaka(amount);
}
