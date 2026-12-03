import { Head, Link, router } from '@inertiajs/react';
import { MessageSquareText, Search } from 'lucide-react';
import { useState } from 'react';
import BookingController from '@/actions/App/Http/Controllers/Bookings/BookingController';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useDebouncedEffect } from '@/hooks/use-debounced-effect';
import { useTranslation } from '@/lib/i18n';
import { formatDateTime } from '@/lib/labels';
import { index } from '@/routes/admin/sms-logs';
import type { Paginated, SmsLogRow, SmsType } from '@/types';

const TYPE_LABELS: Record<SmsType, string> = {
    booking_confirmed: 'Booking confirmed',
    payment_received: 'Payment received',
    due_reminder: 'Due reminder',
    tentative_expiring: 'Hold expiring',
};

type Props = {
    messages: Paginated<SmsLogRow>;
    filters: { q: string; type: SmsType | '' };
};

export default function SmsLogs({ messages, filters }: Props) {
    const { t, locale } = useTranslation();
    const [q, setQ] = useState(filters.q);

    const apply = (next: { q: string; type: string }) =>
        router.get(
            index.url(),
            Object.fromEntries(Object.entries(next).filter(([, v]) => v)),
            { preserveState: true, preserveScroll: true, replace: true },
        );

    useDebouncedEffect(() => {
        if (q !== filters.q) {
            apply({ q, type: filters.type });
        }
    }, [q]);

    return (
        <>
            <Head title={t('SMS log')} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('SMS log')}
                    description={t(
                        'Demo mode: messages are written here instead of being sent to customers.',
                    )}
                />

                <div className="flex flex-wrap gap-3">
                    <div className="relative w-full sm:w-72">
                        <Label htmlFor="q" className="sr-only">
                            {t('Search')}
                        </Label>
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                        <Input
                            id="q"
                            type="search"
                            className="pl-8"
                            placeholder={t('Phone or text')}
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                        />
                    </div>
                    <Select
                        value={filters.type || 'all'}
                        onValueChange={(v) =>
                            apply({ q, type: v === 'all' ? '' : v })
                        }
                    >
                        <SelectTrigger
                            className="w-full sm:w-52"
                            aria-label={t('Message type')}
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">
                                {t('All messages')}
                            </SelectItem>
                            {(Object.keys(TYPE_LABELS) as SmsType[]).map(
                                (type) => (
                                    <SelectItem key={type} value={type}>
                                        {t(TYPE_LABELS[type])}
                                    </SelectItem>
                                ),
                            )}
                        </SelectContent>
                    </Select>
                </div>

                {messages.data.length === 0 ? (
                    <EmptyState
                        icon={MessageSquareText}
                        title={t('No messages yet')}
                    />
                ) : (
                    <div className="grid gap-3">
                        {messages.data.map((m) => (
                            <Card key={m.id} className="py-4">
                                <CardContent className="grid gap-2 px-4">
                                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                                        <span className="font-medium tabular-nums">
                                            {m.phone}
                                        </span>
                                        <Badge variant="secondary">
                                            {t(TYPE_LABELS[m.type])}
                                        </Badge>
                                        {m.booking && (
                                            <Link
                                                href={BookingController.show(
                                                    m.booking.id,
                                                )}
                                                className="text-muted-foreground hover:underline"
                                            >
                                                {m.booking.booking_no}
                                            </Link>
                                        )}
                                        {m.sent_at && (
                                            <span className="ml-auto text-xs text-muted-foreground">
                                                {formatDateTime(
                                                    m.sent_at,
                                                    locale,
                                                )}
                                            </span>
                                        )}
                                    </div>
                                    <p
                                        lang={m.locale}
                                        className="rounded-md bg-muted px-3 py-2 text-sm"
                                    >
                                        {m.message}
                                    </p>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}

                <Pagination page={messages} />
            </div>
        </>
    );
}

SmsLogs.layout = {
    breadcrumbs: [{ title: 'SMS log', href: index() }],
};
