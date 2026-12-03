import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ArrowRightLeft,
    CircleAlert,
    CircleCheck,
    Inbox,
    MessageSquareText,
    Phone,
    RotateCcw,
    Search,
    X,
} from 'lucide-react';
import { useState } from 'react';
import BookingController from '@/actions/App/Http/Controllers/Bookings/BookingController';
import EnquiryController from '@/actions/App/Http/Controllers/Enquiries/EnquiryController';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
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
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { useDebouncedEffect } from '@/hooks/use-debounced-effect';
import { formatNumber } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import {
    EVENT_TYPE_LABELS,
    formatDate,
    formatDateTime,
    SHIFT_LABELS,
} from '@/lib/labels';
import { index } from '@/routes/enquiries';
import type { EnquiryRow, EnquiryStatus, Paginated } from '@/types';

type HallOption = { id: number; name: string; capacity: number };

type Props = {
    enquiries: Paginated<EnquiryRow>;
    filters: { status: EnquiryStatus; q: string };
    counts: { new: number };
    halls: HallOption[];
};

export default function EnquiriesIndex({
    enquiries,
    filters,
    counts,
    halls,
}: Props) {
    const { t } = useTranslation();
    const { errors } = usePage().props;
    const [q, setQ] = useState(filters.q);

    const apply = (next: { status: string; q: string }) =>
        router.get(
            index.url(),
            Object.fromEntries(Object.entries(next).filter(([, v]) => v)),
            { preserveState: true, preserveScroll: true, replace: true },
        );

    useDebouncedEffect(() => {
        if (q !== filters.q) {
            apply({ status: filters.status, q });
        }
    }, [q]);

    return (
        <>
            <Head title={t('Enquiries')} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('Enquiries')}
                    description={t(
                        'Sent from the public website. Convert one to hold the date as a tentative booking.',
                    )}
                />

                <div className="flex flex-wrap items-center gap-3">
                    <ToggleGroup
                        type="single"
                        variant="outline"
                        value={filters.status}
                        onValueChange={(v) => v && apply({ status: v, q })}
                    >
                        <ToggleGroupItem value="new" className="px-3">
                            {t('New')}
                            {counts.new > 0 && (
                                <Badge className="ml-1.5 h-5 px-1.5">
                                    {formatNumber(counts.new)}
                                </Badge>
                            )}
                        </ToggleGroupItem>
                        <ToggleGroupItem value="converted" className="px-3">
                            {t('Converted')}
                        </ToggleGroupItem>
                        <ToggleGroupItem value="closed" className="px-3">
                            {t('Closed')}
                        </ToggleGroupItem>
                    </ToggleGroup>
                    <div className="relative w-full sm:w-72">
                        <Label htmlFor="q" className="sr-only">
                            {t('Search')}
                        </Label>
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                        <Input
                            id="q"
                            type="search"
                            className="pl-8"
                            placeholder={t('Name or phone')}
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                        />
                    </div>
                </div>

                {errors.enquiry && (
                    <Alert variant="destructive">
                        <CircleAlert />
                        <AlertDescription>{errors.enquiry}</AlertDescription>
                    </Alert>
                )}

                {enquiries.data.length === 0 ? (
                    <EmptyState
                        icon={Inbox}
                        title={
                            filters.status === 'new'
                                ? t('No new enquiries')
                                : t('Nothing here yet')
                        }
                    />
                ) : (
                    <div className="grid gap-3">
                        {enquiries.data.map((e) => (
                            <EnquiryCard key={e.id} enquiry={e} halls={halls} />
                        ))}
                    </div>
                )}

                <Pagination page={enquiries} />
            </div>
        </>
    );
}

function EnquiryCard({
    enquiry: e,
    halls,
}: {
    enquiry: EnquiryRow;
    halls: HallOption[];
}) {
    const { t, locale } = useTranslation();

    return (
        <Card className="py-4">
            <CardContent className="grid gap-3 px-4 sm:grid-cols-[1fr_auto] sm:items-start">
                <div className="grid gap-1.5">
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span className="font-medium">{e.name}</span>
                        <a
                            href={`tel:${e.phone}`}
                            className="flex items-center gap-1 text-sm tabular-nums hover:underline"
                        >
                            <Phone className="size-3.5" /> {e.phone}
                        </a>
                        {e.received_at && (
                            <span className="text-xs text-muted-foreground">
                                {t('Received :date', {
                                    date: formatDateTime(e.received_at, locale),
                                })}
                            </span>
                        )}
                    </div>
                    <p className="text-sm">
                        <span className="font-medium">
                            {formatDate(e.event_date, locale)}
                        </span>{' '}
                        · {t(SHIFT_LABELS[e.shift])} ·{' '}
                        {e.hall?.name ?? t('Any hall')} ·{' '}
                        {t(EVENT_TYPE_LABELS[e.event_type])} ·{' '}
                        {t(':count guests', {
                            count: formatNumber(e.guest_count),
                        })}
                    </p>
                    {e.message && (
                        <p className="flex items-start gap-2 text-sm text-muted-foreground">
                            <MessageSquareText className="mt-0.5 size-4 shrink-0" />
                            {e.message}
                        </p>
                    )}
                    {e.status === 'new' && e.past && (
                        <p className="text-sm text-amber-700 dark:text-amber-400">
                            {t('The event date has already passed.')}
                        </p>
                    )}
                    {e.status === 'new' && !e.past && e.slot_free !== null && (
                        <p
                            className={
                                e.slot_free
                                    ? 'flex items-center gap-1.5 text-sm text-emerald-700 dark:text-emerald-400'
                                    : 'flex items-center gap-1.5 text-sm text-amber-700 dark:text-amber-400'
                            }
                        >
                            {e.slot_free ? (
                                <CircleCheck className="size-4" />
                            ) : (
                                <CircleAlert className="size-4" />
                            )}
                            {e.slot_free
                                ? t('The slot is still free.')
                                : t('That slot has been booked since.')}
                        </p>
                    )}
                </div>

                <div className="flex flex-wrap gap-2 sm:justify-end">
                    {e.status === 'new' && (
                        <>
                            <ConvertDialog enquiry={e} halls={halls} />
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() =>
                                    router.post(
                                        EnquiryController.close(e.id).url,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <X /> {t('Close')}
                            </Button>
                        </>
                    )}
                    {e.status === 'converted' && e.booking && (
                        <Button variant="outline" size="sm" asChild>
                            <Link href={BookingController.show(e.booking.id)}>
                                {e.booking.booking_no}
                            </Link>
                        </Button>
                    )}
                    {e.status === 'closed' && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() =>
                                router.post(
                                    EnquiryController.reopen(e.id).url,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <RotateCcw /> {t('Reopen')}
                        </Button>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}

/** Confirms the conversion; asks for a hall when the enquiry left it open. */
function ConvertDialog({
    enquiry,
    halls,
}: {
    enquiry: EnquiryRow;
    halls: HallOption[];
}) {
    const { t, locale } = useTranslation();
    const [open, setOpen] = useState(false);
    const [hall, setHall] = useState(
        enquiry.hall ? String(enquiry.hall.id) : '',
    );
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const fitting = halls.filter((h) => h.capacity >= enquiry.guest_count);

    const convert = () =>
        router.post(
            EnquiryController.convert(enquiry.id).url,
            { hall_id: hall || null },
            {
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (e) => setErrors(e),
            },
        );

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setErrors({});
                setOpen(next);
            }}
        >
            <DialogTrigger asChild>
                <Button size="sm" disabled={enquiry.past}>
                    <ArrowRightLeft /> {t('Convert to booking')}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {t('Convert :name’s enquiry?', { name: enquiry.name })}
                    </DialogTitle>
                    <DialogDescription>
                        {t(
                            'Creates a tentative booking for :date and holds the slot. Add the package and add-ons on the booking afterwards.',
                            { date: formatDate(enquiry.event_date, locale) },
                        )}
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-2">
                    <Label htmlFor={`hall-${enquiry.id}`}>{t('Hall')}</Label>
                    <Select value={hall} onValueChange={setHall}>
                        <SelectTrigger
                            id={`hall-${enquiry.id}`}
                            className="w-full"
                        >
                            <SelectValue placeholder={t('Choose a hall')} />
                        </SelectTrigger>
                        <SelectContent>
                            {fitting.map((h) => (
                                <SelectItem key={h.id} value={String(h.id)}>
                                    {h.name} ·{' '}
                                    {t('Seats :count', {
                                        count: formatNumber(h.capacity),
                                    })}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError
                        message={
                            errors.hall_id ?? errors.shift ?? errors.enquiry
                        }
                    />
                </div>

                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="secondary">{t('Back')}</Button>
                    </DialogClose>
                    <Button onClick={convert} disabled={processing || !hall}>
                        {processing && <Spinner />}
                        {t('Convert to booking')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

EnquiriesIndex.layout = {
    breadcrumbs: [{ title: 'Enquiries', href: index() }],
};
