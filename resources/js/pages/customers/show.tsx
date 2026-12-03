import { Head, Link } from '@inertiajs/react';
import { CalendarPlus, CalendarX2, MapPin, Pencil, Phone } from 'lucide-react';
import BookingController from '@/actions/App/Http/Controllers/Bookings/BookingController';
import CustomerController from '@/actions/App/Http/Controllers/Customers/CustomerController';
import { ConfirmDeleteButton } from '@/components/confirm-delete-button';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { EVENT_TYPE_LABELS, formatDate, SHIFT_LABELS } from '@/lib/labels';
import { index } from '@/routes/customers';
import type { BookingStatus, Customer, EventType, ShiftOption } from '@/types';

type HistoryRow = {
    id: number;
    booking_no: string;
    event_date: string;
    shift: ShiftOption;
    event_type: EventType;
    hall: string;
    status: BookingStatus;
    total: number;
    due: number;
    can_edit: boolean;
};

export default function CustomerShow({
    customer,
    bookings,
    canDelete,
}: {
    customer: Customer;
    bookings: HistoryRow[];
    canDelete: boolean;
}) {
    const { t, locale } = useTranslation();

    return (
        <>
            <Head title={customer.name} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={customer.name}
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <Link
                                    href={CustomerController.edit(customer.id)}
                                >
                                    <Pencil /> {t('Edit')}
                                </Link>
                            </Button>
                            {canDelete && (
                                <ConfirmDeleteButton
                                    action={CustomerController.destroy(
                                        customer.id,
                                    )}
                                    title={t('Delete :name?', {
                                        name: customer.name,
                                    })}
                                    description={t(
                                        'Their past bookings stay on record. Customers with active bookings cannot be deleted.',
                                    )}
                                />
                            )}
                        </>
                    }
                />

                <div className="grid items-start gap-6 lg:grid-cols-[20rem_1fr]">
                    <Card>
                        <CardContent className="grid gap-3 text-sm">
                            <p className="flex items-center gap-2 tabular-nums">
                                <Phone className="size-4 text-muted-foreground" />
                                <a
                                    href={`tel:${customer.phone}`}
                                    className="hover:underline"
                                >
                                    {customer.phone}
                                </a>
                                {customer.alt_phone && (
                                    <span className="text-muted-foreground">
                                        · {customer.alt_phone}
                                    </span>
                                )}
                            </p>
                            {customer.address && (
                                <p className="flex items-start gap-2">
                                    <MapPin className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                    {customer.address}
                                </p>
                            )}
                            {customer.nid && (
                                <p className="text-muted-foreground">
                                    {t('NID')}:{' '}
                                    <span className="tabular-nums">
                                        {customer.nid}
                                    </span>
                                </p>
                            )}
                            {customer.notes && (
                                <p className="whitespace-pre-line text-muted-foreground">
                                    {customer.notes}
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>{t('Booking history')}</CardTitle>
                            <Button size="sm" variant="outline" asChild>
                                <Link href={BookingController.create()}>
                                    <CalendarPlus /> {t('New booking')}
                                </Link>
                            </Button>
                        </CardHeader>
                        <CardContent>
                            {bookings.length === 0 ? (
                                <EmptyState
                                    icon={CalendarX2}
                                    title={t('No bookings yet')}
                                />
                            ) : (
                                <ul className="divide-y">
                                    {bookings.map((b) => (
                                        <li
                                            key={b.id}
                                            className="flex flex-wrap items-center justify-between gap-3 py-3"
                                        >
                                            <div>
                                                <p className="font-medium">
                                                    {formatDate(
                                                        b.event_date,
                                                        locale,
                                                    )}{' '}
                                                    · {t(SHIFT_LABELS[b.shift])}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    <Link
                                                        href={BookingController.show(
                                                            b.id,
                                                        )}
                                                        className="hover:underline"
                                                    >
                                                        {b.booking_no}
                                                    </Link>{' '}
                                                    · {b.hall} ·{' '}
                                                    {t(
                                                        EVENT_TYPE_LABELS[
                                                            b.event_type
                                                        ],
                                                    )}
                                                </p>
                                            </div>
                                            <div className="flex items-center gap-3">
                                                <div className="text-right text-sm tabular-nums">
                                                    <p>{formatTaka(b.total)}</p>
                                                    {b.due > 0 &&
                                                        b.status !==
                                                            'cancelled' && (
                                                            <p className="text-xs text-destructive">
                                                                {t('Due')}{' '}
                                                                {formatTaka(
                                                                    b.due,
                                                                )}
                                                            </p>
                                                        )}
                                                </div>
                                                <StatusBadge
                                                    status={b.status}
                                                />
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
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

CustomerShow.layout = {
    breadcrumbs: [{ title: 'Customers', href: index() }],
};
