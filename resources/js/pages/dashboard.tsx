import { Head, Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    AlarmClock,
    ArrowRight,
    CalendarCheck2,
    CalendarClock,
    CircleAlert,
    Inbox,
    Phone,
    Plus,
    TrendingDown,
    TrendingUp,
} from 'lucide-react';
import type { ReactNode } from 'react';
import BookingController from '@/actions/App/Http/Controllers/Bookings/BookingController';
import { BarChart } from '@/components/bar-chart';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatNumber, formatTaka, formatTakaShort } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import {
    EVENT_TYPE_LABELS,
    formatDate,
    formatDateTime,
    SHIFT_LABELS,
} from '@/lib/labels';
import { dashboard } from '@/routes';
import {
    create as createBooking,
    index as bookingsIndex,
} from '@/routes/bookings';
import { index as enquiriesIndex } from '@/routes/enquiries';
import type {
    DashboardEvent,
    DashboardOperations,
    DashboardRevenue,
} from '@/types';

type Props = {
    operations: DashboardOperations;
    /** Only sent to admins. */
    revenue?: DashboardRevenue;
};

export default function Dashboard({ operations: ops, revenue }: Props) {
    const { t, locale } = useTranslation();

    return (
        <>
            <Head title={t('Dashboard')} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('Dashboard')}
                    description={formatDate(
                        new Intl.DateTimeFormat('en-CA', {
                            timeZone: 'Asia/Dhaka',
                        }).format(new Date()),
                        locale,
                    )}
                    actions={
                        <Button asChild>
                            <Link href={createBooking()}>
                                <Plus /> {t('New booking')}
                            </Link>
                        </Button>
                    }
                />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <Stat
                        icon={CalendarCheck2}
                        label={t('Events today')}
                        value={formatNumber(ops.counts.today)}
                    />
                    <Stat
                        icon={CalendarClock}
                        label={t('Next 14 days')}
                        value={formatNumber(ops.counts.upcoming)}
                    />
                    <Stat
                        icon={AlarmClock}
                        label={t('Holds expiring')}
                        value={formatNumber(ops.counts.expiring)}
                        tone={ops.counts.expiring > 0 ? 'warn' : undefined}
                    />
                    <Stat
                        icon={CircleAlert}
                        label={t('Overdue dues')}
                        value={formatNumber(ops.counts.overdue)}
                        tone={ops.counts.overdue > 0 ? 'bad' : undefined}
                    />
                </div>

                {revenue && <RevenuePanel revenue={revenue} />}

                <div className="grid items-start gap-4 lg:grid-cols-2">
                    <ListCard
                        title={t('Today')}
                        empty={t('No events today.')}
                        items={ops.today}
                        render={(e) => <EventLine event={e} hideDate />}
                    />
                    <ListCard
                        title={t('Upcoming')}
                        description={t('Next 14 days')}
                        empty={t('Nothing booked in the next two weeks.')}
                        items={ops.upcoming}
                        more={
                            ops.counts.upcoming > ops.upcoming.length
                                ? bookingsIndex.url()
                                : undefined
                        }
                        render={(e) => <EventLine event={e} />}
                    />
                    <ListCard
                        title={t('Tentative holds expiring')}
                        description={t(
                            'Call these customers for an advance before the hold lapses.',
                        )}
                        empty={t('No holds expire in the next two days.')}
                        items={ops.expiring}
                        render={(e) => (
                            <EventLine
                                event={e}
                                extra={
                                    e.expires_at && (
                                        <span className="text-amber-700 dark:text-amber-400">
                                            {t('Expires :time', {
                                                time: formatDateTime(
                                                    e.expires_at,
                                                    locale,
                                                ),
                                            })}
                                        </span>
                                    )
                                }
                            />
                        )}
                    />
                    <ListCard
                        title={t('Overdue dues')}
                        description={t(
                            'The event or an instalment date has passed with money still owed.',
                        )}
                        empty={t('No overdue dues.')}
                        items={ops.overdue}
                        render={(e) => (
                            <EventLine
                                event={e}
                                extra={
                                    <span className="text-red-700 dark:text-red-400">
                                        {t(':amount due since :date', {
                                            amount: formatTaka(e.due),
                                            date: formatDate(
                                                e.overdue_since,
                                                locale,
                                            ),
                                        })}
                                    </span>
                                }
                            />
                        )}
                    />
                    <ListCard
                        title={t('New enquiries')}
                        empty={t('No new enquiries.')}
                        items={ops.enquiries}
                        more={enquiriesIndex.url()}
                        count={ops.counts.enquiries}
                        className="lg:col-span-2"
                        render={(q) => (
                            <Link
                                href={enquiriesIndex()}
                                className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 px-4 py-3 hover:bg-muted/50"
                            >
                                <span className="flex items-center gap-2">
                                    <Inbox className="size-4 text-muted-foreground" />
                                    <span className="font-medium">
                                        {q.name}
                                    </span>
                                    <span className="text-sm text-muted-foreground tabular-nums">
                                        {q.phone}
                                    </span>
                                </span>
                                <span className="text-sm text-muted-foreground">
                                    {formatDate(q.event_date, locale)} ·{' '}
                                    {t(SHIFT_LABELS[q.shift])} ·{' '}
                                    {q.hall ?? t('Any hall')} ·{' '}
                                    {t(':count guests', {
                                        count: formatNumber(q.guest_count),
                                    })}
                                </span>
                            </Link>
                        )}
                    />
                </div>
            </div>
        </>
    );
}

function RevenuePanel({ revenue }: { revenue: DashboardRevenue }) {
    const { t, locale } = useTranslation();
    const { booked, free } = revenue.shifts;
    const occupancy = booked + free > 0 ? (booked / (booked + free)) * 100 : 0;
    const change = revenue.month_revenue - revenue.previous_month_revenue;
    const monthName = (ym: string) => {
        const [y, m] = ym.split('-').map(Number);

        return new Intl.DateTimeFormat(locale === 'bn' ? 'bn-BD' : 'en-GB', {
            month: 'short',
        }).format(new Date(y, m - 1, 1));
    };

    return (
        <div className="grid gap-4 lg:grid-cols-[1fr_2fr]">
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                <Card className="gap-2 py-5">
                    <CardHeader className="px-5">
                        <CardDescription>
                            {t('Revenue this month')}
                        </CardDescription>
                        <CardTitle className="text-3xl tabular-nums">
                            {formatTaka(revenue.month_revenue)}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="flex items-center gap-1.5 px-5 text-sm text-muted-foreground">
                        {change >= 0 ? (
                            <TrendingUp className="size-4" />
                        ) : (
                            <TrendingDown className="size-4" />
                        )}
                        {t(':amount vs last month', {
                            amount: `${change >= 0 ? '+' : '−'}${formatTaka(Math.abs(change))}`,
                        })}
                    </CardContent>
                </Card>
                <Card className="gap-2 py-5">
                    <CardHeader className="px-5">
                        <CardDescription>
                            {t('Shifts booked this month')}
                        </CardDescription>
                        <CardTitle className="text-3xl tabular-nums">
                            {formatNumber(booked)}
                            <span className="text-base font-normal text-muted-foreground">
                                {' '}
                                / {formatNumber(booked + free)}
                            </span>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-2 px-5">
                        <div
                            className="h-2 overflow-hidden rounded-full bg-muted"
                            role="meter"
                            aria-valuemin={0}
                            aria-valuemax={100}
                            aria-valuenow={Math.round(occupancy)}
                            aria-label={t('Occupancy')}
                        >
                            <div
                                className="h-full rounded-full bg-rose-800 dark:bg-rose-600"
                                style={{ width: `${occupancy}%` }}
                            />
                        </div>
                        <p className="text-sm text-muted-foreground">
                            {t(':percent% booked · :free free', {
                                percent: Math.round(occupancy),
                                free: formatNumber(free),
                            })}
                        </p>
                    </CardContent>
                </Card>
            </div>
            <Card className="gap-2 py-5">
                <CardHeader className="px-5">
                    <CardTitle>{t('Revenue, last 6 months')}</CardTitle>
                    <CardDescription>
                        {t('Payments received, by month')}
                    </CardDescription>
                </CardHeader>
                <CardContent className="px-3">
                    <BarChart
                        label={t('Revenue, last 6 months')}
                        data={revenue.chart.map((m) => ({
                            label: monthName(m.month),
                            value: m.revenue,
                        }))}
                        format={formatTakaShort}
                    />
                </CardContent>
            </Card>
        </div>
    );
}

function Stat({
    icon: Icon,
    label,
    value,
    tone,
}: {
    icon: LucideIcon;
    label: string;
    value: string;
    tone?: 'warn' | 'bad';
}) {
    return (
        <Card className="gap-1 py-4">
            <CardContent className="flex items-center gap-3 px-4">
                <span
                    className={
                        tone === 'bad'
                            ? 'rounded-lg bg-red-50 p-2 text-red-700 dark:bg-red-950 dark:text-red-300'
                            : tone === 'warn'
                              ? 'rounded-lg bg-amber-50 p-2 text-amber-700 dark:bg-amber-950 dark:text-amber-300'
                              : 'rounded-lg bg-muted p-2 text-muted-foreground'
                    }
                >
                    <Icon className="size-5" />
                </span>
                <div>
                    <p className="text-2xl font-semibold tabular-nums">
                        {value}
                    </p>
                    <p className="text-xs text-muted-foreground">{label}</p>
                </div>
            </CardContent>
        </Card>
    );
}

function ListCard<T extends { id: number }>({
    title,
    description,
    empty,
    items,
    render,
    more,
    count,
    className,
}: {
    title: string;
    description?: string;
    empty: string;
    items: T[];
    render: (item: T) => ReactNode;
    more?: string;
    count?: number;
    className?: string;
}) {
    const { t } = useTranslation();

    return (
        <Card className={`gap-0 overflow-hidden py-0 ${className ?? ''}`}>
            <CardHeader className="flex flex-row items-start justify-between gap-3 border-b px-4 py-4">
                <div className="grid gap-1.5">
                    <CardTitle className="text-base">
                        {title}
                        {count !== undefined && count > 0 && (
                            <span className="ml-2 text-sm font-normal text-muted-foreground">
                                {formatNumber(count)}
                            </span>
                        )}
                    </CardTitle>
                    {description && (
                        <CardDescription>{description}</CardDescription>
                    )}
                </div>
                {more && (
                    <div className="shrink-0">
                        <Link
                            href={more}
                            className="flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                        >
                            {t('View all')} <ArrowRight className="size-4" />
                        </Link>
                    </div>
                )}
            </CardHeader>
            {items.length === 0 ? (
                <p className="px-4 py-8 text-center text-sm text-muted-foreground">
                    {empty}
                </p>
            ) : (
                <ul className="divide-y">
                    {items.map((item) => (
                        <li key={item.id}>{render(item)}</li>
                    ))}
                </ul>
            )}
        </Card>
    );
}

function EventLine({
    event: e,
    hideDate,
    extra,
}: {
    event: DashboardEvent;
    hideDate?: boolean;
    extra?: ReactNode;
}) {
    const { t, locale } = useTranslation();

    return (
        <Link
            href={BookingController.show(e.id)}
            className="grid gap-1 px-4 py-3 hover:bg-muted/50"
        >
            <span className="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span className="font-medium">{e.customer.name}</span>
                <StatusBadge status={e.status} />
                <span className="ml-auto text-xs text-muted-foreground tabular-nums">
                    {e.booking_no}
                </span>
            </span>
            <span className="text-sm text-muted-foreground">
                {!hideDate && <>{formatDate(e.event_date, locale)} · </>}
                {t(SHIFT_LABELS[e.shift])} · {e.hall} ·{' '}
                {t(EVENT_TYPE_LABELS[e.event_type])} ·{' '}
                {t(':count guests', { count: formatNumber(e.guest_count) })}
            </span>
            <span className="flex items-center gap-1 text-sm">
                <Phone className="size-3.5 text-muted-foreground" />
                <span className="tabular-nums">{e.customer.phone}</span>
                {extra && <span className="ml-2">{extra}</span>}
            </span>
        </Link>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
