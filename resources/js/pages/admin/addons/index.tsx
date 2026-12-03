import { Head, Link } from '@inertiajs/react';
import { Pencil, Plus, Sparkles } from 'lucide-react';
import AddonController from '@/actions/App/Http/Controllers/Admin/AddonController';
import { ActiveBadge } from '@/components/active-badge';
import { ConfirmDeleteButton } from '@/components/confirm-delete-button';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/admin/addons';
import type { Addon } from '@/types';

type AddonRow = Addon & { bookings_count: number };

export default function AddonsIndex({ addons }: { addons: AddonRow[] }) {
    const { t } = useTranslation();

    const addButton = (
        <Button asChild>
            <Link href={AddonController.create()}>
                <Plus /> {t('Add add-on')}
            </Link>
        </Button>
    );

    return (
        <>
            <Head title={t('Add-ons')} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('Add-ons')}
                    description={t(
                        'Extras like decoration, stage and lighting, charged per booking or per guest.',
                    )}
                    actions={addons.length > 0 && addButton}
                />

                {addons.length === 0 ? (
                    <EmptyState
                        icon={Sparkles}
                        title={t('No add-ons yet')}
                        action={addButton}
                    />
                ) : (
                    <Card className="py-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('Name')}</TableHead>
                                    <TableHead className="text-right">
                                        {t('Price')}
                                    </TableHead>
                                    <TableHead className="hidden sm:table-cell">
                                        {t('Used by')}
                                    </TableHead>
                                    <TableHead>{t('Status')}</TableHead>
                                    <TableHead className="w-24">
                                        <span className="sr-only">
                                            {t('Actions')}
                                        </span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {addons.map((addon) => (
                                    <TableRow key={addon.id}>
                                        <TableCell className="font-medium">
                                            {addon.name}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {formatTaka(addon.price)}
                                            <span className="text-muted-foreground">
                                                {' '}
                                                /{' '}
                                                {addon.price_type ===
                                                'per_guest'
                                                    ? t('guest')
                                                    : t('booking')}
                                            </span>
                                        </TableCell>
                                        <TableCell className="hidden text-muted-foreground sm:table-cell">
                                            {t(':count bookings', {
                                                count: addon.bookings_count,
                                            })}
                                        </TableCell>
                                        <TableCell>
                                            <ActiveBadge
                                                active={addon.is_active}
                                            />
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex justify-end">
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    asChild
                                                >
                                                    <Link
                                                        href={AddonController.edit(
                                                            addon.id,
                                                        )}
                                                        aria-label={t('Edit')}
                                                    >
                                                        <Pencil className="size-4" />
                                                    </Link>
                                                </Button>
                                                <ConfirmDeleteButton
                                                    action={AddonController.destroy(
                                                        addon.id,
                                                    )}
                                                    title={t('Delete :name?', {
                                                        name: addon.name,
                                                    })}
                                                    description={t(
                                                        'Add-ons used by bookings cannot be deleted. Deactivate them instead.',
                                                    )}
                                                />
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </Card>
                )}
            </div>
        </>
    );
}

AddonsIndex.layout = {
    breadcrumbs: [{ title: 'Add-ons', href: index() }],
};
