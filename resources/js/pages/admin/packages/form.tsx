import { Form, Head, Link } from '@inertiajs/react';
import PackageController from '@/actions/App/Http/Controllers/Admin/PackageController';
import { ActiveField } from '@/components/active-field';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/admin/packages';
import type { Package } from '@/types';

export default function PackageForm({
    package: pkg,
}: {
    package: Package | null;
}) {
    const { t } = useTranslation();
    const action = pkg
        ? PackageController.update.form(pkg.id)
        : PackageController.store.form();
    const title = pkg ? t('Edit :name', { name: pkg.name }) : t('Add package');

    return (
        <>
            <Head title={title} />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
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
                                            defaultValue={pkg?.name}
                                            required
                                            maxLength={100}
                                        />
                                        <InputError message={errors.name} />
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="price_per_guest">
                                                {t('Price per guest (৳)')}
                                            </Label>
                                            <Input
                                                id="price_per_guest"
                                                name="price_per_guest"
                                                type="number"
                                                min={0}
                                                inputMode="numeric"
                                                defaultValue={
                                                    pkg?.price_per_guest
                                                }
                                                required
                                            />
                                            <InputError
                                                message={errors.price_per_guest}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="min_guests">
                                                {t('Minimum guests')}
                                            </Label>
                                            <Input
                                                id="min_guests"
                                                name="min_guests"
                                                type="number"
                                                min={0}
                                                inputMode="numeric"
                                                defaultValue={
                                                    pkg?.min_guests ?? 0
                                                }
                                                required
                                            />
                                            <InputError
                                                message={errors.min_guests}
                                            />
                                        </div>
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="description">
                                            {t('Description')}
                                        </Label>
                                        <Textarea
                                            id="description"
                                            name="description"
                                            rows={2}
                                            defaultValue={
                                                pkg?.description ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.description}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="included_items">
                                            {t('Included items')}
                                        </Label>
                                        <Textarea
                                            id="included_items"
                                            name="included_items"
                                            rows={7}
                                            defaultValue={(
                                                pkg?.included_items ?? []
                                            ).join('\n')}
                                            aria-describedby="included_items_hint"
                                        />
                                        <p
                                            id="included_items_hint"
                                            className="text-sm text-muted-foreground"
                                        >
                                            {t('One item per line.')}
                                        </p>
                                        <InputError
                                            message={errors.included_items}
                                        />
                                    </div>

                                    <ActiveField
                                        defaultChecked={pkg?.is_active ?? true}
                                        hint={t(
                                            'Inactive packages cannot be chosen for new bookings.',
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
                                    {pkg
                                        ? t('Save changes')
                                        : t('Create package')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

PackageForm.layout = {
    breadcrumbs: [{ title: 'Packages', href: index() }],
};
