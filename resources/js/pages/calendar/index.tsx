import FullCalendar from '@fullcalendar/react';
import type {
    CalendarRef,
    DateClickInfo,
    EventClickInfo,
    EventDisplayInfo,
    EventInput,
    EventSourceFuncInfo,
} from '@fullcalendar/react';
import dayGridPlugin from '@fullcalendar/react/daygrid';
import interactionPlugin from '@fullcalendar/react/interaction';
import listPlugin from '@fullcalendar/react/list';
import bnLocale from '@fullcalendar/react/locales/bn';
import classicTheme from '@fullcalendar/react/themes/classic';
import '@fullcalendar/react/skeleton.css';
import '@fullcalendar/react/themes/classic/theme.css';
import '@fullcalendar/react/themes/classic/palette.css';
import { Head, Link, router } from '@inertiajs/react';
import { CalendarPlus, Printer } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import BookingController from '@/actions/App/Http/Controllers/Bookings/BookingController';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import {
    EVENT_TYPE_LABELS,
    SHIFT_LABELS,
    STATUS_LABELS,
    todayInDhaka,
} from '@/lib/labels';
import { calendar, eventSheet } from '@/routes';
import { events as eventsRoute } from '@/routes/calendar';
import type {
    BookingStatus,
    CalendarBooking,
    ShiftChoice,
    ShiftOption,
} from '@/types';

type Props = {
    halls: { id: number; name: string }[];
    shifts: ShiftChoice[];
};

/** Status colours, matching the status badges. */
const COLOURS: Record<BookingStatus, string> = {
    tentative:
        'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950 dark:text-amber-100 dark:border-amber-700',
    confirmed:
        'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-950 dark:text-emerald-100 dark:border-emerald-700',
    completed:
        'bg-sky-100 text-sky-900 border-sky-300 dark:bg-sky-950 dark:text-sky-100 dark:border-sky-700',
    cancelled:
        'bg-zinc-100 text-zinc-500 border-zinc-300 line-through dark:bg-zinc-900 dark:border-zinc-700',
};

/** The same colours as hex, for FullCalendar's own event styling. */
const EVENT_COLOURS: Record<BookingStatus, { bg: string; text: string }> = {
    tentative: { bg: '#fde68a', text: '#78350f' },
    confirmed: { bg: '#a7f3d0', text: '#064e3b' },
    completed: { bg: '#bae6fd', text: '#0c4a6e' },
    cancelled: { bg: '#e4e4e7', text: '#71717a' },
};

const SHIFT_ORDER: Record<ShiftOption, number> = {
    full_day: 0,
    lunch: 1,
    dinner: 2,
};

export default function CalendarPage({ halls }: Props) {
    const { t, locale } = useTranslation();
    const calendarRef = useRef<CalendarRef>(null);
    const [hall, setHall] = useState('all');
    const [showCancelled, setShowCancelled] = useState(false);
    const [loading, setLoading] = useState(false);
    const [sheetDate, setSheetDate] = useState(todayInDhaka());

    const fetchEvents = useCallback(
        async (info: EventSourceFuncInfo): Promise<EventInput[]> => {
            const url = eventsRoute.url({
                query: {
                    start: info.startStr.slice(0, 10),
                    end: info.endStr.slice(0, 10),
                    hall: hall === 'all' ? undefined : hall,
                    cancelled: showCancelled ? 1 : undefined,
                },
            });
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error(`Calendar request failed: ${response.status}`);
            }

            const rows = (await response.json()) as CalendarBooking[];

            return rows.map((b) => ({
                id: String(b.id),
                start: b.date,
                allDay: true,
                title: `${t(SHIFT_LABELS[b.shift])} · ${b.customer}`,
                color: EVENT_COLOURS[b.status].bg,
                contrastColor: EVENT_COLOURS[b.status].text,
                className: b.status === 'cancelled' ? 'line-through' : '',
                extendedProps: { booking: b, order: SHIFT_ORDER[b.shift] },
            }));
        },
        [hall, showCancelled, t],
    );

    // Reload when filters change.
    useEffect(() => {
        calendarRef.current?.getApi().refetchEvents();
    }, [fetchEvents]);

    const onDateClick = (arg: DateClickInfo) => {
        if (arg.dateStr < todayInDhaka()) {
            return;
        }

        router.visit(
            BookingController.create({
                query: {
                    event_date: arg.dateStr,
                    hall_id: hall === 'all' ? undefined : hall,
                },
            }),
        );
    };

    const onEventClick = (arg: EventClickInfo) => {
        arg.jsEvent.preventDefault();
        router.visit(BookingController.show(Number(arg.event.id)));
    };

    return (
        <>
            <Head title={t('Calendar')} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('Calendar')}
                    description={t(
                        'Click a free date to start a booking, or a booking to open it.',
                    )}
                    actions={
                        <Button asChild>
                            <Link href={BookingController.create()}>
                                <CalendarPlus /> {t('New booking')}
                            </Link>
                        </Button>
                    }
                />

                <div className="flex flex-wrap items-center gap-4">
                    <div className="w-56">
                        <Select value={hall} onValueChange={setHall}>
                            <SelectTrigger aria-label={t('Hall')}>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">
                                    {t('All halls')}
                                </SelectItem>
                                {halls.map((h) => (
                                    <SelectItem key={h.id} value={String(h.id)}>
                                        {h.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="show-cancelled"
                            checked={showCancelled}
                            onCheckedChange={(v) =>
                                setShowCancelled(v === true)
                            }
                        />
                        <Label htmlFor="show-cancelled">
                            {t('Show cancelled')}
                        </Label>
                    </div>
                    <ul
                        className="flex flex-wrap gap-3 text-xs"
                        aria-label={t('Legend')}
                    >
                        {(['tentative', 'confirmed', 'completed'] as const).map(
                            (s) => (
                                <li
                                    key={s}
                                    className="flex items-center gap-1.5"
                                >
                                    <span
                                        className={`size-3 rounded-sm border ${COLOURS[s]}`}
                                    />
                                    {t(STATUS_LABELS[s])}
                                </li>
                            ),
                        )}
                    </ul>
                    {loading && <Spinner />}
                    <div className="flex items-center gap-2 lg:ml-auto">
                        <Input
                            type="date"
                            className="w-40"
                            aria-label={t('Event sheet date')}
                            value={sheetDate}
                            onChange={(e) => setSheetDate(e.target.value)}
                        />
                        <Button variant="outline" asChild>
                            <a
                                href={eventSheet.url({
                                    query: { date: sheetDate || undefined },
                                })}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <Printer /> {t('Event sheet')}
                            </a>
                        </Button>
                    </div>
                </div>

                <Card>
                    <CardContent className="calendar-shell">
                        <FullCalendar
                            ref={calendarRef}
                            plugins={[
                                classicTheme,
                                dayGridPlugin,
                                listPlugin,
                                interactionPlugin,
                            ]}
                            initialView="dayGridMonth"
                            timeZone="Asia/Dhaka"
                            locales={[bnLocale]}
                            locale={locale === 'bn' ? 'bn' : 'en-gb'}
                            firstDay={6}
                            height="auto"
                            headerToolbar={{
                                left: 'prev,next today',
                                center: 'title',
                                right: 'dayGridMonth,listMonth',
                            }}
                            noEventsText={t('No bookings in this period')}
                            dayMaxEvents={4}
                            eventOrder="order"
                            events={fetchEvents}
                            loading={setLoading}
                            dateClick={onDateClick}
                            eventClick={onEventClick}
                            eventContent={(arg) => <EventChip arg={arg} />}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function EventChip({ arg }: { arg: EventDisplayInfo }) {
    const { t } = useTranslation();
    const b = arg.event.extendedProps.booking as CalendarBooking;

    if (arg.view.type.startsWith('list')) {
        return (
            <span>
                <span className="font-medium">{b.booking_no}</span> ·{' '}
                {t(SHIFT_LABELS[b.shift])} · {b.hall} · {b.customer} ·{' '}
                {t(EVENT_TYPE_LABELS[b.event_type])} ·{' '}
                {t(':count guests', { count: b.guest_count })}
            </span>
        );
    }

    return (
        <span
            className="block truncate px-1 text-xs"
            title={`${b.booking_no} · ${b.hall} · ${b.customer}`}
        >
            {arg.event.title}
        </span>
    );
}

CalendarPage.layout = {
    breadcrumbs: [{ title: 'Calendar', href: calendar() }],
};
