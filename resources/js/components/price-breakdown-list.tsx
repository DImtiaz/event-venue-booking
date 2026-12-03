import { Separator } from '@/components/ui/separator';
import { formatNumber, formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import type { PriceBreakdown } from '@/types';

/** Line-by-line price of a booking, ending in the total. */
export function PriceBreakdownList({
    breakdown: b,
}: {
    breakdown: PriceBreakdown;
}) {
    const { t } = useTranslation();

    return (
        <dl className="grid gap-2 text-sm" aria-live="polite">
            <Row
                label={`${t('Hall rent')} × ${b.hall.shifts}`}
                value={b.hall.amount}
            />
            {b.package && (
                <Row
                    label={`${b.package.name} × ${formatNumber(b.package.guests)}`}
                    value={b.package.amount}
                />
            )}
            {b.addons.map((a) => (
                <Row
                    key={a.addon_id}
                    label={
                        a.quantity > 1
                            ? `${a.name} × ${formatNumber(a.quantity)}`
                            : a.name
                    }
                    value={a.amount}
                />
            ))}
            <Separator />
            <Row label={t('Subtotal')} value={b.subtotal} />
            {b.vat_amount > 0 && (
                <Row
                    label={t('VAT :percent%', { percent: b.vat_percent })}
                    value={b.vat_amount}
                />
            )}
            {b.discount > 0 && (
                <Row label={t('Discount')} value={-b.discount} />
            )}
            <Separator />
            <div className="flex items-baseline justify-between">
                <dt className="font-medium">{t('Total')}</dt>
                <dd className="text-2xl font-semibold tabular-nums">
                    {formatTaka(b.total)}
                </dd>
            </div>
        </dl>
    );
}

function Row({ label, value }: { label: string; value: number }) {
    return (
        <div className="flex justify-between gap-4">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="tabular-nums">
                {value < 0 ? `−${formatTaka(-value)}` : formatTaka(value)}
            </dd>
        </div>
    );
}
