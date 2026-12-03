import { Head, Link, usePage } from '@inertiajs/react';
import {
    Ban,
    BadgeCheck,
    CalendarCheck2,
    CalendarClock,
    CircleAlert,
    FileText,
    Clock,
    HandCoins,
    MapPin,
    Pencil,
    Phone,
    Printer,
    PlusCircle,
    ReceiptText,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import BookingAgreementController from '@/actions/App/Http/Controllers/Bookings/BookingAgreementController';
import BookingController from '@/actions/App/Http/Controllers/Bookings/BookingController';
import CustomerController from '@/actions/App/Http/Controllers/Customers/CustomerController';
import PaymentController from '@/actions/App/Http/Controllers/Payments/PaymentController';
import PaymentReceiptController from '@/actions/App/Http/Controllers/Payments/PaymentReceiptController';
import { BookingStatusActions } from '@/components/booking-status-actions';
import { ConfirmDeleteButton } from '@/components/confirm-delete-button';
import { EmptyState } from '@/components/empty-state';
import { InstallmentPlanDialog } from '@/components/installment-plan-dialog';
import { PageHeader } from '@/components/page-header';
import { PaymentDialog } from '@/components/payment-dialog';
import { PriceBreakdownList } from '@/components/price-breakdown-list';
import { StatusBadge } from '@/components/status-badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatNumber, formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import {
    EVENT_TYPE_LABELS,
    formatDate,
    formatDateTime,
    PAYMENT_METHOD_LABELS,
    SHIFT_LABELS,
} from '@/lib/labels';
import { index } from '@/routes/bookings';
import type {
    BookingActions,
    BookingDetail,
    BookingInstallment,
    BookingPayment,
    TimelineEvent,
} from '@/types';

type Props = {
    booking: BookingDetail;
    payments: BookingPayment[];
    installments: BookingInstallment[];
    timeline: TimelineEvent[];
    can: BookingActions;
};

const TIMELINE: Record<
    TimelineEvent['type'],
    { icon: LucideIcon; label: string }
> = {
    created: { icon: PlusCircle, label: 'Booking created' },
    payment: { icon: HandCoins, label: 'Payment received' },
    confirmed: { icon: BadgeCheck, label: 'Confirmed' },
    completed: { icon: CalendarCheck2, label: 'Completed' },
    cancelled: { icon: Ban, label: 'Cancelled' },
};

export default function BookingShow({
    booking,
    payments,
    installments,
    timeline,
    can,
}: Props) {
    const { t, locale } = useTranslation();
    const { errors } = usePage().props;
    const cancelled = booking.status === 'cancelled';

    return (
        <>
            <Head title={booking.booking_no} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={booking.booking_no}
                    description={`${formatDate(booking.event_date, locale)} · ${t(SHIFT_LABELS[booking.shift])} · ${booking.hall}`}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Button variant="outline" asChild>
                                <a
                                    href={
                                        BookingAgreementController(booking.id)
                                            .url
                                    }
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <FileText /> {t('Agreement')}
                                </a>
                            </Button>
                            <BookingStatusActions
                                booking={booking}
                                can={can}
                                hasPayments={payments.length > 0}
                            />
                            {can.edit && (
                                <Button variant="outline" asChild>
                                    <Link
                                        href={BookingController.edit(
                                            booking.id,
                                        )}
                                    >
                                        <Pencil /> {t('Edit')}
                                    </Link>
                                </Button>
                            )}
                            {can.delete && (
                                <ConfirmDeleteButton
                                    action={BookingController.destroy(
                                        booking.id,
                                    )}
                                    title={t('Delete :name?', {
                                        name: booking.booking_no,
                                    })}
                                    description={t(
                                        'The booking is removed from lists and its slot is freed. Payments stay on record.',
                                    )}
                                />
                            )}
                        </div>
                    }
                />

                {(errors.status ?? errors.payment) && (
                    <Alert variant="destructive">
                        <CircleAlert />
                        <AlertDescription>
                            {errors.status ?? errors.payment}
                        </AlertDescription>
                    </Alert>
                )}

                {booking.status === 'tentative' &&
                    booking.tentative_expires_at && (
                        <Alert>
                            <CalendarClock />
                            <AlertDescription>
                                {t(
                                    'Tentative hold. Expires :date unless an advance is paid and the booking is confirmed.',
                                    {
                                        date: formatDateTime(
                                            booking.tentative_expires_at,
                                            locale,
                                        ),
                                    },
                                )}
                            </AlertDescription>
                        </Alert>
                    )}

                {cancelled && (
                    <Alert>
                        <Ban />
                        <AlertDescription>
                            <span>
                                {t('Cancelled')}: {booking.cancel_reason}
                                {booking.refund_amount !== null &&
                                    booking.refund_amount > 0 &&
                                    ` · ${t('Refund')} ${formatTaka(booking.refund_amount)}`}
                            </span>
                        </AlertDescription>
                    </Alert>
                )}

                <div className="grid items-start gap-6 lg:grid-cols-[1fr_22rem]">
                    <div className="grid gap-6">
                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle>{t('Event')}</CardTitle>
                                <StatusBadge status={booking.status} />
                            </CardHeader>
                            <CardContent>
                                <dl className="grid gap-4 text-sm sm:grid-cols-2">
                                    <Detail label={t('Date')}>
                                        {formatDate(booking.event_date, locale)}
                                    </Detail>
                                    <Detail label={t('Shift')}>
                                        {t(SHIFT_LABELS[booking.shift])}
                                    </Detail>
                                    <Detail label={t('Hall')}>
                                        {booking.hall}
                                    </Detail>
                                    <Detail label={t('Event type')}>
                                        {t(
                                            EVENT_TYPE_LABELS[
                                                booking.event_type
                                            ],
                                        )}
                                    </Detail>
                                    <Detail label={t('Guests')}>
                                        {formatNumber(booking.guest_count)}
                                    </Detail>
                                    <Detail label={t('Package')}>
                                        {booking.package ?? '—'}
                                    </Detail>
                                    {booking.notes && (
                                        <div className="sm:col-span-2">
                                            <Detail label={t('Notes')}>
                                                <span className="whitespace-pre-line">
                                                    {booking.notes}
                                                </span>
                                            </Detail>
                                        </div>
                                    )}
                                </dl>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                                <CardTitle>{t('Payments')}</CardTitle>
                                <div className="flex flex-wrap gap-2">
                                    {can.plan_installments && (
                                        <InstallmentPlanDialog
                                            booking={booking}
                                            installments={installments}
                                        />
                                    )}
                                    {can.add_payment && (
                                        <PaymentDialog
                                            booking={booking}
                                            trigger={
                                                <Button size="sm">
                                                    <HandCoins />{' '}
                                                    {t('Record payment')}
                                                </Button>
                                            }
                                        />
                                    )}
                                </div>
                            </CardHeader>
                            <CardContent className="grid gap-4">
                                {payments.length === 0 ? (
                                    <EmptyState
                                        icon={ReceiptText}
                                        title={t('No payments yet')}
                                    />
                                ) : (
                                    <ul className="divide-y text-sm">
                                        {payments.map((p) => (
                                            <li
                                                key={p.id}
                                                className="flex flex-wrap items-center justify-between gap-2 py-3"
                                            >
                                                <div>
                                                    <p className="font-medium">
                                                        {formatDate(
                                                            p.paid_on,
                                                            locale,
                                                        )}{' '}
                                                        ·{' '}
                                                        {t(
                                                            PAYMENT_METHOD_LABELS[
                                                                p.method
                                                            ],
                                                        )}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {p.receipt_no}
                                                        {p.transaction_ref &&
                                                            ` · ${p.transaction_ref}`}
                                                        {p.received_by &&
                                                            ` · ${p.received_by}`}
                                                    </p>
                                                </div>
                                                <div className="flex items-center gap-1">
                                                    <span className="mr-2 font-medium tabular-nums">
                                                        {formatTaka(p.amount)}
                                                    </span>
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
                                                                {
                                                                    no: p.receipt_no,
                                                                },
                                                            )}
                                                        >
                                                            <Printer className="size-4" />
                                                        </a>
                                                    </Button>
                                                    {p.can_edit && (
                                                        <PaymentDialog
                                                            booking={booking}
                                                            payment={p}
                                                            trigger={
                                                                <Button
                                                                    variant="ghost"
                                                                    size="icon"
                                                                    aria-label={t(
                                                                        'Edit :name',
                                                                        {
                                                                            name: p.receipt_no,
                                                                        },
                                                                    )}
                                                                >
                                                                    <Pencil className="size-4" />
                                                                </Button>
                                                            }
                                                        />
                                                    )}
                                                    {p.can_delete && (
                                                        <ConfirmDeleteButton
                                                            action={PaymentController.destroy(
                                                                p.id,
                                                            )}
                                                            title={t(
                                                                'Delete :name?',
                                                                {
                                                                    name: p.receipt_no,
                                                                },
                                                            )}
                                                            description={t(
                                                                'The receipt number will not be reused.',
                                                            )}
                                                        />
                                                    )}
                                                </div>
                                            </li>
                                        ))}
                                    </ul>
                                )}

                                {installments.length > 0 && (
                                    <div className="grid gap-2">
                                        <h3 className="text-sm font-medium">
                                            {t('Installment plan')}
                                        </h3>
                                        <ul className="grid gap-1 text-sm">
                                            {installments.map((i) => (
                                                <li
                                                    key={i.id}
                                                    className="flex items-center justify-between gap-2"
                                                >
                                                    <span className="flex items-center gap-2">
                                                        {formatDate(
                                                            i.due_date,
                                                            locale,
                                                        )}
                                                        {i.overdue && (
                                                            <Badge variant="destructive">
                                                                {t('Overdue')}
                                                            </Badge>
                                                        )}
                                                    </span>
                                                    <span className="tabular-nums">
                                                        {formatTaka(i.amount)}
                                                    </span>
                                                </li>
                                            ))}
                                        </ul>
                                    </div>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>{t('Timeline')}</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <ol className="relative grid gap-4 border-l pl-6 text-sm">
                                    {timeline.map((e, n) => {
                                        const Icon = TIMELINE[e.type].icon;

                                        return (
                                            <li key={n} className="relative">
                                                <span className="absolute top-0 -left-[2.1rem] flex size-6 items-center justify-center rounded-full border bg-background">
                                                    <Icon className="size-3.5 text-muted-foreground" />
                                                </span>
                                                <p className="font-medium">
                                                    {t(TIMELINE[e.type].label)}
                                                    {e.amount !== undefined &&
                                                        ` · ${formatTaka(e.amount)}`}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {e.type === 'payment'
                                                        ? formatDate(
                                                              e.at.slice(0, 10),
                                                              locale,
                                                          )
                                                        : formatDateTime(
                                                              e.at,
                                                              locale,
                                                          )}
                                                    {e.by &&
                                                        ` · ${t('by :name', { name: e.by })}`}
                                                </p>
                                                {e.detail && (
                                                    <p className="mt-1 text-muted-foreground">
                                                        {e.detail}
                                                    </p>
                                                )}
                                            </li>
                                        );
                                    })}
                                </ol>
                            </CardContent>
                        </Card>
                    </div>

                    <div className="grid gap-6 lg:sticky lg:top-4">
                        <Card>
                            <CardHeader>
                                <CardTitle>{t('Customer')}</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-2 text-sm">
                                <Link
                                    href={CustomerController.show(
                                        booking.customer.id,
                                    )}
                                    className="font-medium hover:underline"
                                >
                                    {booking.customer.name}
                                </Link>
                                <p className="flex items-center gap-2 tabular-nums">
                                    <Phone className="size-4 text-muted-foreground" />
                                    <a
                                        href={`tel:${booking.customer.phone}`}
                                        className="hover:underline"
                                    >
                                        {booking.customer.phone}
                                    </a>
                                </p>
                                {booking.customer.address && (
                                    <p className="flex items-start gap-2">
                                        <MapPin className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                        {booking.customer.address}
                                    </p>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>{t('Price')}</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-4 text-sm">
                                {booking.breakdown && (
                                    <PriceBreakdownList
                                        breakdown={booking.breakdown}
                                    />
                                )}
                                <dl className="grid gap-2 rounded-md bg-muted p-3">
                                    <div className="flex justify-between">
                                        <dt>{t('Paid')}</dt>
                                        <dd className="tabular-nums">
                                            {formatTaka(booking.paid)}
                                        </dd>
                                    </div>
                                    <div className="flex justify-between font-medium">
                                        <dt>{t('Due')}</dt>
                                        <dd
                                            className={
                                                booking.due > 0 && !cancelled
                                                    ? 'text-destructive tabular-nums'
                                                    : 'tabular-nums'
                                            }
                                        >
                                            {cancelled
                                                ? '—'
                                                : formatTaka(booking.due)}
                                        </dd>
                                    </div>
                                </dl>
                                {booking.created_by && (
                                    <p className="flex items-center gap-2 text-xs text-muted-foreground">
                                        <Clock className="size-3.5" />
                                        {t('Booked by :name', {
                                            name: booking.created_by,
                                        })}
                                    </p>
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}

function Detail({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid gap-0.5">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd>{children}</dd>
        </div>
    );
}

BookingShow.layout = {
    breadcrumbs: [{ title: 'Bookings', href: index() }],
};
