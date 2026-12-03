import { Head, Link } from '@inertiajs/react';
import { Building2, ImageOff, Pencil, Plus, Users } from 'lucide-react';
import HallController from '@/actions/App/Http/Controllers/Admin/HallController';
import { ActiveBadge } from '@/components/active-badge';
import { ConfirmDeleteButton } from '@/components/confirm-delete-button';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatNumber, formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/admin/halls';
import type { Hall } from '@/types';

type HallRow = Hall & { upcoming_bookings_count: number };

export default function HallsIndex({ halls }: { halls: HallRow[] }) {
    const { t } = useTranslation();

    const addButton = (
        <Button asChild>
            <Link href={HallController.create()}>
                <Plus /> {t('Add hall')}
            </Link>
        </Button>
    );

    return (
        <>
            <Head title={t('Halls')} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('Halls')}
                    description={t(
                        'Rooms you rent out, with capacity and rent per shift.',
                    )}
                    actions={halls.length > 0 && addButton}
                />

                {halls.length === 0 ? (
                    <EmptyState
                        icon={Building2}
                        title={t('No halls yet')}
                        description={t(
                            'Add your first hall to start taking bookings.',
                        )}
                        action={addButton}
                    />
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {halls.map((hall) => (
                            <Card
                                key={hall.id}
                                className="gap-0 overflow-hidden py-0"
                            >
                                <div className="aspect-video bg-muted">
                                    {hall.photos[0] ? (
                                        <img
                                            src={hall.photos[0].url}
                                            alt={hall.name}
                                            className="size-full object-cover"
                                            loading="lazy"
                                        />
                                    ) : (
                                        <div className="flex size-full items-center justify-center text-muted-foreground">
                                            <ImageOff className="size-8" />
                                        </div>
                                    )}
                                </div>
                                <CardContent className="flex flex-col gap-3 p-4">
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <h2 className="font-medium">
                                                {hall.name}
                                            </h2>
                                            <p className="flex items-center gap-1 text-sm text-muted-foreground">
                                                <Users className="size-3.5" />
                                                {t(':count seated', {
                                                    count: formatNumber(
                                                        hall.capacity,
                                                    ),
                                                })}
                                            </p>
                                        </div>
                                        <ActiveBadge active={hall.is_active} />
                                    </div>
                                    <div className="flex items-end justify-between">
                                        <div>
                                            <p className="text-lg font-semibold tabular-nums">
                                                {formatTaka(hall.base_rent)}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {t('per shift')} ·{' '}
                                                {t(':count upcoming bookings', {
                                                    count: hall.upcoming_bookings_count,
                                                })}
                                            </p>
                                        </div>
                                        <div className="flex">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                asChild
                                            >
                                                <Link
                                                    href={HallController.edit(
                                                        hall.id,
                                                    )}
                                                    aria-label={t('Edit')}
                                                >
                                                    <Pencil className="size-4" />
                                                </Link>
                                            </Button>
                                            <ConfirmDeleteButton
                                                action={HallController.destroy(
                                                    hall.id,
                                                )}
                                                title={t('Delete :name?', {
                                                    name: hall.name,
                                                })}
                                                description={t(
                                                    'Past bookings keep their record. Halls with upcoming bookings cannot be deleted.',
                                                )}
                                            />
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

HallsIndex.layout = {
    breadcrumbs: [{ title: 'Halls', href: index() }],
};
