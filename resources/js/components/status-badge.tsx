import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/lib/i18n';
import { STATUS_LABELS } from '@/lib/labels';
import { cn } from '@/lib/utils';
import type { BookingStatus } from '@/types';

const STYLES: Record<BookingStatus, string> = {
    tentative:
        'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200',
    confirmed:
        'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-700 dark:bg-emerald-950 dark:text-emerald-200',
    completed:
        'border-sky-300 bg-sky-50 text-sky-800 dark:border-sky-700 dark:bg-sky-950 dark:text-sky-200',
    cancelled:
        'border-zinc-300 bg-zinc-50 text-zinc-500 line-through dark:border-zinc-700 dark:bg-zinc-900',
};

export function StatusBadge({ status }: { status: BookingStatus }) {
    const { t } = useTranslation();

    return (
        <Badge variant="outline" className={cn('font-medium', STYLES[status])}>
            {t(STATUS_LABELS[status])}
        </Badge>
    );
}
