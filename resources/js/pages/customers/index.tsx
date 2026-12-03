import { Head, Link, router } from '@inertiajs/react';
import { Plus, Search, Users } from 'lucide-react';
import { useState } from 'react';
import CustomerController from '@/actions/App/Http/Controllers/Customers/CustomerController';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useDebouncedEffect } from '@/hooks/use-debounced-effect';
import { useTranslation } from '@/lib/i18n';
import { formatDate } from '@/lib/labels';
import { index } from '@/routes/customers';
import type { Paginated } from '@/types';

type CustomerRow = {
    id: number;
    name: string;
    phone: string;
    address: string | null;
    bookings_count: number;
    last_event_date: string | null;
};

export default function CustomersIndex({
    customers,
    filters,
}: {
    customers: Paginated<CustomerRow>;
    filters: { q: string };
}) {
    const { t, locale } = useTranslation();
    const [q, setQ] = useState(filters.q);

    useDebouncedEffect(() => {
        router.get(index.url(), q ? { q } : {}, {
            preserveState: true,
            replace: true,
        });
    }, [q]);

    return (
        <>
            <Head title={t('Customers')} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('Customers')}
                    actions={
                        <Button asChild>
                            <Link href={CustomerController.create()}>
                                <Plus /> {t('Add customer')}
                            </Link>
                        </Button>
                    }
                />

                <div className="relative max-w-sm">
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

                {customers.data.length === 0 ? (
                    <EmptyState
                        icon={Users}
                        title={
                            filters.q
                                ? t('No customers match your search')
                                : t('No customers yet')
                        }
                    />
                ) : (
                    <Card className="py-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('Name')}</TableHead>
                                    <TableHead>{t('Phone')}</TableHead>
                                    <TableHead className="hidden md:table-cell">
                                        {t('Address')}
                                    </TableHead>
                                    <TableHead className="text-right">
                                        {t('Bookings')}
                                    </TableHead>
                                    <TableHead className="hidden text-right sm:table-cell">
                                        {t('Last event')}
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {customers.data.map((c) => (
                                    <TableRow
                                        key={c.id}
                                        className="cursor-pointer"
                                        onClick={() =>
                                            router.visit(
                                                CustomerController.show.url(
                                                    c.id,
                                                ),
                                            )
                                        }
                                    >
                                        <TableCell className="font-medium">
                                            <Link
                                                href={CustomerController.show(
                                                    c.id,
                                                )}
                                                className="hover:underline"
                                                onClick={(e) =>
                                                    e.stopPropagation()
                                                }
                                            >
                                                {c.name}
                                            </Link>
                                        </TableCell>
                                        <TableCell className="tabular-nums">
                                            {c.phone}
                                        </TableCell>
                                        <TableCell className="hidden max-w-xs truncate text-muted-foreground md:table-cell">
                                            {c.address}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {c.bookings_count}
                                        </TableCell>
                                        <TableCell className="hidden text-right text-muted-foreground sm:table-cell">
                                            {c.last_event_date
                                                ? formatDate(
                                                      c.last_event_date.slice(
                                                          0,
                                                          10,
                                                      ),
                                                      locale,
                                                  )
                                                : '—'}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </Card>
                )}

                <Pagination page={customers} />
            </div>
        </>
    );
}

CustomersIndex.layout = {
    breadcrumbs: [{ title: 'Customers', href: index() }],
};
