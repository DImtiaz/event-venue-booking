import { Head, Link, usePage } from '@inertiajs/react';
import { Pencil, Plus, UserCog } from 'lucide-react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import { ActiveBadge } from '@/components/active-badge';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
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
import { formatNumber } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/admin/users';
import type { StaffUser } from '@/types';

type Row = StaffUser & { bookings_count: number };

export default function UsersIndex({ users }: { users: Row[] }) {
    const { t } = useTranslation();
    const { auth } = usePage().props;

    const addButton = (
        <Button asChild>
            <Link href={UserController.create()}>
                <Plus /> {t('Add user')}
            </Link>
        </Button>
    );

    return (
        <>
            <Head title={t('Users')} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('Users')}
                    description={t(
                        'Staff accounts. Deactivate someone who has left: their history stays.',
                    )}
                    actions={addButton}
                />

                {users.length === 0 ? (
                    <EmptyState icon={UserCog} title={t('No users yet')} />
                ) : (
                    <Card className="py-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('Name')}</TableHead>
                                    <TableHead>{t('Role')}</TableHead>
                                    <TableHead className="hidden md:table-cell">
                                        {t('Status')}
                                    </TableHead>
                                    <TableHead className="hidden text-right sm:table-cell">
                                        {t('Bookings created')}
                                    </TableHead>
                                    <TableHead className="w-12">
                                        <span className="sr-only">
                                            {t('Actions')}
                                        </span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {users.map((u) => (
                                    <TableRow
                                        key={u.id}
                                        className={
                                            u.is_active ? '' : 'opacity-60'
                                        }
                                    >
                                        <TableCell>
                                            <p className="font-medium">
                                                {u.name}
                                                {u.id === auth.user.id && (
                                                    <span className="ml-2 text-xs font-normal text-muted-foreground">
                                                        ({t('you')})
                                                    </span>
                                                )}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {u.email}
                                            </p>
                                        </TableCell>
                                        <TableCell>
                                            <Badge
                                                variant={
                                                    u.role === 'admin'
                                                        ? 'default'
                                                        : 'secondary'
                                                }
                                            >
                                                {t(
                                                    u.role === 'admin'
                                                        ? 'Admin'
                                                        : 'Manager',
                                                )}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="hidden md:table-cell">
                                            <ActiveBadge active={u.is_active} />
                                        </TableCell>
                                        <TableCell className="hidden text-right tabular-nums sm:table-cell">
                                            {formatNumber(u.bookings_count)}
                                        </TableCell>
                                        <TableCell>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                asChild
                                            >
                                                <Link
                                                    href={UserController.edit(
                                                        u.id,
                                                    )}
                                                    aria-label={t(
                                                        'Edit :name',
                                                        { name: u.name },
                                                    )}
                                                >
                                                    <Pencil className="size-4" />
                                                </Link>
                                            </Button>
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

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Users', href: index() }],
};
