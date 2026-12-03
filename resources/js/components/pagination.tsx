import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/lib/i18n';
import type { Paginated } from '@/types';

export function Pagination<T>({ page }: { page: Paginated<T> }) {
    const { t } = useTranslation();

    if (page.last_page <= 1) {
        return null;
    }

    return (
        <nav
            className="flex items-center justify-between gap-2 text-sm"
            aria-label={t('Pagination')}
        >
            <p className="text-muted-foreground">
                {t('Showing :from–:to of :total', {
                    from: page.from ?? 0,
                    to: page.to ?? 0,
                    total: page.total,
                })}
            </p>
            <div className="flex gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    asChild={page.prev_page_url !== null}
                    disabled={page.prev_page_url === null}
                >
                    {page.prev_page_url ? (
                        <Link href={page.prev_page_url} preserveScroll>
                            <ChevronLeft /> {t('Previous')}
                        </Link>
                    ) : (
                        <span>
                            <ChevronLeft /> {t('Previous')}
                        </span>
                    )}
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    asChild={page.next_page_url !== null}
                    disabled={page.next_page_url === null}
                >
                    {page.next_page_url ? (
                        <Link href={page.next_page_url} preserveScroll>
                            {t('Next')} <ChevronRight />
                        </Link>
                    ) : (
                        <span>
                            {t('Next')} <ChevronRight />
                        </span>
                    )}
                </Button>
            </div>
        </nav>
    );
}
