const taka = new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 });

/** BDT, whole taka with thousand separators: ৳60,000 */
export function formatTaka(amount: number): string {
    return `৳${taka.format(Math.round(amount))}`;
}

export function formatNumber(value: number): string {
    return taka.format(value);
}
