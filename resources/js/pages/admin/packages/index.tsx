import { Head, Link } from '@inertiajs/react';
import { Pencil, Plus, UtensilsCrossed } from 'lucide-react';
import PackageController from '@/actions/App/Http/Controllers/Admin/PackageController';
import { ActiveBadge } from '@/components/active-badge';
import { ConfirmDeleteButton } from '@/components/confirm-delete-button';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/admin/packages';
import type { Package } from '@/types';

type PackageRow = Package & { bookings_count: number };

export default function PackagesIndex({
    packages,
}: {
    packages: PackageRow[];
}) {
    const { t } = useTranslation();

    const addButton = (
        <Button asChild>
            <Link href={PackageController.create()}>
                <Plus /> {t('Add package')}
            </Link>
        </Button>
    );

    return (
        <>
            <Head title={t('Packages')} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('Packages')}
                    description={t('Catering packages priced per guest.')}
                    actions={packages.length > 0 && addButton}
                />

                {packages.length === 0 ? (
                    <EmptyState
                        icon={UtensilsCrossed}
                        title={t('No packages yet')}
                        action={addButton}
                    />
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {packages.map((pkg) => (
                            <Card key={pkg.id}>
                                <CardHeader>
                                    <div className="flex items-start justify-between gap-2">
                                        <CardTitle>{pkg.name}</CardTitle>
                                        <ActiveBadge active={pkg.is_active} />
                                    </div>
                                    <p className="text-lg font-semibold tabular-nums">
                                        {formatTaka(pkg.price_per_guest)}
                                        <span className="text-sm font-normal text-muted-foreground">
                                            {' '}
                                            / {t('guest')}
                                        </span>
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {t('Minimum :count guests', {
                                            count: pkg.min_guests,
                                        })}
                                    </p>
                                </CardHeader>
                                <CardContent className="flex-1">
                                    <ul className="list-inside list-disc space-y-0.5 text-sm text-muted-foreground">
                                        {(pkg.included_items ?? []).map(
                                            (item) => (
                                                <li key={item}>{item}</li>
                                            ),
                                        )}
                                    </ul>
                                </CardContent>
                                <CardFooter className="justify-between">
                                    <span className="text-xs text-muted-foreground">
                                        {t('Used by :count bookings', {
                                            count: pkg.bookings_count,
                                        })}
                                    </span>
                                    <div className="flex">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            asChild
                                        >
                                            <Link
                                                href={PackageController.edit(
                                                    pkg.id,
                                                )}
                                                aria-label={t('Edit')}
                                            >
                                                <Pencil className="size-4" />
                                            </Link>
                                        </Button>
                                        <ConfirmDeleteButton
                                            action={PackageController.destroy(
                                                pkg.id,
                                            )}
                                            title={t('Delete :name?', {
                                                name: pkg.name,
                                            })}
                                            description={t(
                                                'Packages used by bookings cannot be deleted. Deactivate them instead.',
                                            )}
                                        />
                                    </div>
                                </CardFooter>
                            </Card>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

PackagesIndex.layout = {
    breadcrumbs: [{ title: 'Packages', href: index() }],
};
