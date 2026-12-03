import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import { ActiveField } from '@/components/active-field';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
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
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/admin/users';
import type { StaffRole, StaffUser } from '@/types';

type Props = { user: StaffUser | null; is_self?: boolean };

export default function UserForm({ user, is_self: isSelf = false }: Props) {
    const { t } = useTranslation();
    const [role, setRole] = useState<StaffRole>(user?.role ?? 'manager');
    const action = user
        ? UserController.update.form(user.id)
        : UserController.store.form();
    const title = user ? t('Edit :name', { name: user.name }) : t('Add user');

    return (
        <>
            <Head title={title} />
            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4 md:p-6">
                <PageHeader title={title} />

                <Form {...action} className="flex flex-col gap-6">
                    {({ processing, errors }) => (
                        <>
                            <Card>
                                <CardContent className="grid gap-5">
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">
                                            {t('Name')}
                                        </Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={user?.name}
                                            required
                                            maxLength={100}
                                            autoComplete="off"
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="email">
                                            {t('Email')}
                                        </Label>
                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            defaultValue={user?.email}
                                            required
                                            autoComplete="off"
                                        />
                                        <InputError message={errors.email} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="role">
                                            {t('Role')}
                                        </Label>
                                        <input
                                            type="hidden"
                                            name="role"
                                            value={role}
                                        />
                                        <Select
                                            value={role}
                                            onValueChange={(v) =>
                                                setRole(v as StaffRole)
                                            }
                                            disabled={isSelf}
                                        >
                                            <SelectTrigger
                                                id="role"
                                                className="w-full"
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="manager">
                                                    {t('Manager')}
                                                </SelectItem>
                                                <SelectItem value="admin">
                                                    {t('Admin')}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <p className="text-sm text-muted-foreground">
                                            {role === 'admin'
                                                ? t(
                                                      'Admins see everything, including revenue, reports and settings.',
                                                  )
                                                : t(
                                                      'Managers handle bookings, payments and enquiries but never see revenue totals.',
                                                  )}
                                        </p>
                                        <InputError message={errors.role} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="password">
                                            {user
                                                ? t('New password')
                                                : t('Password')}
                                        </Label>
                                        <PasswordInput
                                            id="password"
                                            name="password"
                                            required={!user}
                                            autoComplete="new-password"
                                        />
                                        {user && (
                                            <p className="text-sm text-muted-foreground">
                                                {t(
                                                    'Leave blank to keep the current password.',
                                                )}
                                            </p>
                                        )}
                                        <InputError message={errors.password} />
                                    </div>
                                    {isSelf ? (
                                        <input
                                            type="hidden"
                                            name="is_active"
                                            value="1"
                                        />
                                    ) : (
                                        <ActiveField
                                            defaultChecked={
                                                user?.is_active ?? true
                                            }
                                            hint={t(
                                                'Inactive users cannot sign in.',
                                            )}
                                        />
                                    )}
                                    <InputError message={errors.is_active} />
                                </CardContent>
                            </Card>

                            <div className="flex justify-end gap-2">
                                <Button variant="secondary" asChild>
                                    <Link href={index()}>{t('Cancel')}</Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {user
                                        ? t('Save changes')
                                        : t('Create user')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

UserForm.layout = {
    breadcrumbs: [{ title: 'Users', href: index() }],
};
