import { Form, Head, Link } from '@inertiajs/react';
import AddonController from '@/actions/App/Http/Controllers/Admin/AddonController';
import { ActiveField } from '@/components/active-field';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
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
import { index } from '@/routes/admin/addons';
import type { Addon } from '@/types';

export default function AddonForm({ addon }: { addon: Addon | null }) {
    const { t } = useTranslation();
    const action = addon
        ? AddonController.update.form(addon.id)
        : AddonController.store.form();
    const title = addon
        ? t('Edit :name', { name: addon.name })
        : t('Add add-on');

    return (
        <>
            <Head title={title} />
            <div className="mx-auto flex w-full max-w-xl flex-col gap-6 p-4 md:p-6">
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
                                            defaultValue={addon?.name}
                                            required
                                            maxLength={100}
                                        />
                                        <InputError message={errors.name} />
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="price_type">
                                                {t('Charged')}
                                            </Label>
                                            <Select
                                                name="price_type"
                                                defaultValue={
                                                    addon?.price_type ?? 'fixed'
                                                }
                                            >
                                                <SelectTrigger id="price_type">
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="fixed">
                                                        {t(
                                                            'Per booking (fixed)',
                                                        )}
                                                    </SelectItem>
                                                    <SelectItem value="per_guest">
                                                        {t('Per guest')}
                                                    </SelectItem>
                                                </SelectContent>
                                            </Select>
                                            <InputError
                                                message={errors.price_type}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="price">
                                                {t('Price (৳)')}
                                            </Label>
                                            <Input
                                                id="price"
                                                name="price"
                                                type="number"
                                                min={0}
                                                inputMode="numeric"
                                                defaultValue={addon?.price}
                                                required
                                            />
                                            <InputError
                                                message={errors.price}
                                            />
                                        </div>
                                    </div>

                                    <ActiveField
                                        defaultChecked={
                                            addon?.is_active ?? true
                                        }
                                        hint={t(
                                            'Inactive add-ons cannot be chosen for new bookings.',
                                        )}
                                    />
                                </CardContent>
                            </Card>

                            <div className="flex justify-end gap-2">
                                <Button variant="secondary" asChild>
                                    <Link href={index()}>{t('Cancel')}</Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {addon
                                        ? t('Save changes')
                                        : t('Create add-on')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

AddonForm.layout = {
    breadcrumbs: [{ title: 'Add-ons', href: index() }],
};
