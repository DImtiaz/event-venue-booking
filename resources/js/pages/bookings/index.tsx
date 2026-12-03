import { Head, Link, router } from '@inertiajs/react';
import { CalendarX2, Pencil, Plus, Search, X } from 'lucide-react';
import { useState } from 'react';
import BookingController from '@/actions/App/Http/Controllers/Bookings/BookingController';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { StatusBadge } from '@/components/status-badge';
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
import { formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import {
    EVENT_TYPE_LABELS,
    formatDate,
    SHIFT_LABELS,
    STATUS_LABELS,
} from '@/lib/labels';
import { index } from '@/routes/bookings';
import type { BookingRow, BookingStatus, Paginated } from '@/types';

type Filters = {
    q: string;
    status: string;
    hall: string;
    from: string;
    to: string;
};

type Props = {
    bookings: Paginated<BookingRow>;
    filters: Filters;
    halls: { id: number; name: string }[];
};

const ALL = 'all';

export default function BookingsIndex({ bookings, filters, halls }: Props) {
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
            <Head title={t('Bookings')} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('Bookings')}
                    actions={
                        <Button asChild>
                            <Link href={BookingController.create()}>
                                <Plus /> {t('New booking')}
                            </Link>
                        </Button>
                    }
                />

                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_10rem_12rem_9.5rem_9.5rem_auto]">
                    <div className="relative">
                        <Label htmlFor="q" className="sr-only">
                            {t('Search')}
                        </Label>
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                        <Input
                            id="q"
                            type="search"
                            className="pl-8"
                            placeholder={t('Booking no, phone or name')}
                            value={values.q}
                            onChange={(e) => set('q', e.target.value)}
                        />
                    </div>
                    <Select
                        value={values.status || ALL}
                        onValueChange={(v) => set('status', v)}
                    >
                        <SelectTrigger aria-label={t('Status')}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>
                                {t('All statuses')}
                            </SelectItem>
                            {(
                                Object.keys(STATUS_LABELS) as BookingStatus[]
                            ).map((s) => (
                                <SelectItem key={s} value={s}>
                                    {t(STATUS_LABELS[s])}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Select
                        value={values.hall || ALL}
                        onValueChange={(v) => set('hall', v)}
                    >
                        <SelectTrigger aria-label={t('Hall')}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ALL}>
                                {t('All halls')}
                            </SelectItem>
                            {halls.map((h) => (
                                <SelectItem key={h.id} value={String(h.id)}>
                                    {h.name}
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
                                const empty = {
                                    q: '',
                                    status: '',
                                    hall: '',
                                    from: '',
                                    to: '',
                                };
                                setValues(empty);
                                apply(empty);
                            }}
                        >
                            <X /> {t('Clear')}
                        </Button>
                    )}
                </div>

                {bookings.data.length === 0 ? (
                    <EmptyState
                        icon={CalendarX2}
                        title={
                            filtered
                                ? t('No bookings match these filters')
                                : t('No bookings yet')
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
                                    <TableHead>{t('Booking')}</TableHead>
                                    <TableHead>{t('Event')}</TableHead>
                                    <TableHead className="hidden md:table-cell">
                                        {t('Customer')}
                                    </TableHead>
                                    <TableHead>{t('Status')}</TableHead>
                                    <TableHead className="hidden text-right sm:table-cell">
                                        {t('Total')}
                                    </TableHead>
                                    <TableHead className="text-right">
                                        {t('Due')}
                                    </TableHead>
                                    <TableHead className="w-12">
                                        <span className="sr-only">
                                            {t('Actions')}
                                        </span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {bookings.data.map((b) => (
                                    <TableRow key={b.id}>
                                        <TableCell>
                                            <Link
                                                href={BookingController.show(
                                                    b.id,
                                                )}
                                                className="font-medium tabular-nums hover:underline"
                                            >
                                                {b.booking_no}
                                            </Link>
                                            <div className="text-xs text-muted-foreground">
                                                {b.hall}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <div className="whitespace-nowrap">
                                                {formatDate(
                                                    b.event_date,
                                                    locale,
                                                )}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {t(SHIFT_LABELS[b.shift])} ·{' '}
                                                {t(
                                                    EVENT_TYPE_LABELS[
                                                        b.event_type
                                                    ],
                                                )}{' '}
                                                ·{' '}
                                                {t(':count guests', {
                                                    count: b.guest_count,
                                                })}
                                            </div>
                                        </TableCell>
                                        <TableCell className="hidden md:table-cell">
                                            <div>{b.customer.name}</div>
                                            <div className="text-xs text-muted-foreground tabular-nums">
                                                {b.customer.phone}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <StatusBadge status={b.status} />
                                        </TableCell>
                                        <TableCell className="hidden text-right tabular-nums sm:table-cell">
                                            {formatTaka(b.total)}
                                        </TableCell>
                                        <TableCell
                                            className={`text-right tabular-nums ${b.due > 0 && b.status !== 'cancelled' ? 'font-medium text-destructive' : 'text-muted-foreground'}`}
                                        >
                                            {b.status === 'cancelled'
                                                ? '—'
                                                : formatTaka(b.due)}
                                        </TableCell>
                                        <TableCell>
                                            {b.can_edit && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    asChild
                                                >
                                                    <Link
                                                        href={BookingController.edit(
                                                            b.id,
                                                        )}
                                                        aria-label={t(
                                                            'Edit :name',
                                                            {
                                                                name: b.booking_no,
                                                            },
                                                        )}
                                                    >
                                                        <Pencil className="size-4" />
                                                    </Link>
                                                </Button>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </Card>
                )}

                <Pagination page={bookings} />
            </div>
        </>
    );
}

BookingsIndex.layout = {
    breadcrumbs: [{ title: 'Bookings', href: index() }],
};
