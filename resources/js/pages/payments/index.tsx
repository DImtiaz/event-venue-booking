import { Head, Link, router } from '@inertiajs/react';
import { Printer, ReceiptText, Search, X } from 'lucide-react';
import { useState } from 'react';
import BookingController from '@/actions/App/Http/Controllers/Bookings/BookingController';
import PaymentReceiptController from '@/actions/App/Http/Controllers/Payments/PaymentReceiptController';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useDebouncedEffect } from '@/hooks/use-debounced-effect';
import { formatNumber, formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { formatDate, PAYMENT_METHOD_LABELS } from '@/lib/labels';
import { index } from '@/routes/payments';
import type { Paginated, PaymentMethod, PaymentRow } from '@/types';

type Filters = {
    q: string;
    method: string;
    from: string;
    to: string;
};

type Props = {
    payments: Paginated<PaymentRow>;
    /** Only sent to admins. */
    summary: { total: number; count: number } | null;
    filters: Filters;
};

const ALL = 'all';
const EMPTY: Filters = { q: '', method: '', from: '', to: '' };

export default function PaymentsIndex({ payments, summary, filters }: Props) {
    const { t, locale } = useTranslation();
    const [values, setValues] = useState<Filters>(filters);

    const apply = (next: Filters) => {
        const query = Object.fromEntries(
            Object.entries(next).filter(([, v]) => v !== ''),
        );
        router.get(index.url(), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const set = (key: keyof Filters, value: string) => {
        const next = { ...values, [key]: value === ALL ? '' : value };
        setValues(next);

        if (key !== 'q') {
            apply(next);
        }
    };

    useDebouncedEffect(() => apply(values), [values.q]);

    const filtered = Object.values(filters).some((v) => v !== '');

    return (
        <>
            <Head title={t('Payments')} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('Payments')}
                    description={t(
                        'Payments are recorded from each booking’s page.',
                    )}
                />

                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_11rem_9.5rem_9.5rem_auto]">
                    <div className="relative">
                        <Label htmlFor="q" className="sr-only">
                            {t('Search')}
                        </Label>
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                        <Input
                            id="q"
                            type="search"
                            className="pl-8"
                            placeholder={t(
                                'Receipt, booking no, phone or name',
                            )}
                            value={values.q}
                            onChange={(e) => set('q', e.target.value)}
                        />
                    </div>
                    <Select
                        value={values.method || ALL}
                        onValueChange={(v) => set('method', v)}
                    >
                        <SelectTrigger aria-label={t('Method')}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>
                                {t('All methods')}
                            </SelectItem>
                            {(
                                Object.keys(
                                    PAYMENT_METHOD_LABELS,
                                ) as PaymentMethod[]
                            ).map((m) => (
                                <SelectItem key={m} value={m}>
                                    {t(PAYMENT_METHOD_LABELS[m])}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Input
                        type="date"
                        aria-label={t('From date')}
                        value={values.from}
                        onChange={(e) => set('from', e.target.value)}
                    />
                    <Input
                        type="date"
                        aria-label={t('To date')}
                        value={values.to}
                        onChange={(e) => set('to', e.target.value)}
                    />
                    {filtered && (
                        <Button
                            variant="ghost"
                            onClick={() => {
                                setValues(EMPTY);
                                apply(EMPTY);
                            }}
                        >
                            <X /> {t('Clear')}
                        </Button>
                    )}
                </div>

                {summary && (
                    <p className="text-sm text-muted-foreground">
                        {t(':count payments totalling :total', {
                            count: formatNumber(summary.count),
                            total: formatTaka(summary.total),
                        })}
                    </p>
                )}

                {payments.data.length === 0 ? (
                    <EmptyState
                        icon={ReceiptText}
                        title={
                            filtered
                                ? t('No payments match these filters')
                                : t('No payments yet')
                        }
                        description={
                            filtered
                                ? t(
                                      'Try a different search or clear the filters.',
                                  )
                                : undefined
                        }
                    />
                ) : (
                    <Card className="py-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('Receipt')}</TableHead>
                                    <TableHead>{t('Booking')}</TableHead>
                                    <TableHead className="hidden md:table-cell">
                                        {t('Method')}
                                    </TableHead>
                                    <TableHead className="hidden lg:table-cell">
                                        {t('Received by')}
                                    </TableHead>
                                    <TableHead className="text-right">
                                        {t('Amount')}
                                    </TableHead>
                                    <TableHead className="w-12">
                                        <span className="sr-only">
                                            {t('Actions')}
                                        </span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {payments.data.map((p) => (
                                    <TableRow key={p.id}>
                                        <TableCell>
                                            <div className="font-medium tabular-nums">
                                                {p.receipt_no}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {formatDate(p.paid_on, locale)}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <Link
                                                href={BookingController.show(
                                                    p.booking.id,
                                                )}
                                                className="tabular-nums hover:underline"
                                            >
                                                {p.booking.booking_no}
                                            </Link>
                                            <div className="text-xs text-muted-foreground">
                                                {p.customer}
                                            </div>
                                        </TableCell>
                                        <TableCell className="hidden md:table-cell">
                                            {t(PAYMENT_METHOD_LABELS[p.method])}
                                            {p.transaction_ref && (
                                                <div className="text-xs text-muted-foreground">
                                                    {p.transaction_ref}
                                                </div>
                                            )}
                                        </TableCell>
                                        <TableCell className="hidden lg:table-cell">
                                            {p.received_by ?? '—'}
                                        </TableCell>
                                        <TableCell className="text-right font-medium tabular-nums">
                                            {formatTaka(p.amount)}
                                        </TableCell>
                                        <TableCell>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                asChild
                                            >
                                                <a
                                                    href={
                                                        PaymentReceiptController(
                                                            p.id,
                                                        ).url
                                                    }
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    aria-label={t(
                                                        'Print receipt :no',
                                                        { no: p.receipt_no },
                                                    )}
                                                >
                                                    <Printer className="size-4" />
                                                </a>
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </Card>
                )}

                <Pagination page={payments} />
            </div>
        </>
    );
}

PaymentsIndex.layout = {
    breadcrumbs: [{ title: 'Payments', href: index() }],
};
