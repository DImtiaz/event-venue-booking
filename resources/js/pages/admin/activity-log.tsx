import { Head, Link, router } from '@inertiajs/react';
import { History, Search } from 'lucide-react';
import { useState } from 'react';
import BookingController from '@/actions/App/Http/Controllers/Bookings/BookingController';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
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
import { useDebouncedEffect } from '@/hooks/use-debounced-effect';
import { useTranslation } from '@/lib/i18n';
import { formatDateTime } from '@/lib/labels';
import { index } from '@/routes/admin/activity';
import type { ActivityRow, Paginated } from '@/types';

type Filters = { q: string; action: string; user: string };

type Props = {
    entries: Paginated<ActivityRow>;
    filters: Filters;
    actions: string[];
    users: { id: number; name: string }[];
};

const ACTION_STYLES: Record<string, string> = {
    cancelled:
        'border-red-300 text-red-700 dark:border-red-800 dark:text-red-300',
    deleted:
        'border-red-300 text-red-700 dark:border-red-800 dark:text-red-300',
    expired:
        'border-amber-300 text-amber-700 dark:border-amber-800 dark:text-amber-300',
    confirmed:
        'border-emerald-300 text-emerald-700 dark:border-emerald-800 dark:text-emerald-300',
};

export default function ActivityLog({
    entries,
    filters,
    actions,
    users,
}: Props) {
    const { t, locale } = useTranslation();
    const [q, setQ] = useState(filters.q);

    const apply = (next: Filters) =>
        router.get(
            index.url(),
            Object.fromEntries(Object.entries(next).filter(([, v]) => v)),
            { preserveState: true, preserveScroll: true, replace: true },
        );

    useDebouncedEffect(() => {
        if (q !== filters.q) {
            apply({ ...filters, q });
        }
    }, [q]);

    const label = (action: string) =>
        t(action.charAt(0).toUpperCase() + action.slice(1));

    return (
        <>
            <Head title={t('Activity log')} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('Activity log')}
                    description={t(
                        'Who created, edited, cancelled or deleted what, and when.',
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
                            placeholder={t('Booking no, name…')}
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                        />
                    </div>
                    <Select
                        value={filters.action || 'all'}
                        onValueChange={(v) =>
                            apply({
                                ...filters,
                                q,
                                action: v === 'all' ? '' : v,
                            })
                        }
                    >
                        <SelectTrigger
                            className="w-full sm:w-44"
                            aria-label={t('Action')}
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">
                                {t('All actions')}
                            </SelectItem>
                            {actions.map((a) => (
                                <SelectItem key={a} value={a}>
                                    {label(a)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Select
                        value={filters.user || 'all'}
                        onValueChange={(v) =>
                            apply({ ...filters, q, user: v === 'all' ? '' : v })
                        }
                    >
                        <SelectTrigger
                            className="w-full sm:w-48"
                            aria-label={t('User')}
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{t('Everyone')}</SelectItem>
                            {users.map((u) => (
                                <SelectItem key={u.id} value={String(u.id)}>
                                    {u.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>

                {entries.data.length === 0 ? (
                    <EmptyState
                        icon={History}
                        title={t('Nothing logged yet')}
                    />
                ) : (
                    <Card className="py-0">
                        <ul className="divide-y">
                            {entries.data.map((e) => (
                                <li
                                    key={e.id}
                                    className="grid gap-1 px-4 py-3 sm:grid-cols-[10rem_1fr_auto] sm:items-center sm:gap-4"
                                >
                                    <span className="text-xs text-muted-foreground tabular-nums">
                                        {e.at && formatDateTime(e.at, locale)}
                                    </span>
                                    <span className="flex flex-wrap items-center gap-2 text-sm">
                                        <Badge
                                            variant="outline"
                                            className={ACTION_STYLES[e.action]}
                                        >
                                            {label(e.action)}
                                        </Badge>
                                        {e.booking_id ? (
                                            <Link
                                                href={BookingController.show(
                                                    e.booking_id,
                                                )}
                                                className="hover:underline"
                                            >
                                                {e.description}
                                            </Link>
                                        ) : (
                                            e.description
                                        )}
                                    </span>
                                    <span className="text-sm text-muted-foreground">
                                        {e.user ?? t('System')}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </Card>
                )}

                <Pagination page={entries} />
            </div>
        </>
    );
}

ActivityLog.layout = {
    breadcrumbs: [{ title: 'Activity log', href: index() }],
};
