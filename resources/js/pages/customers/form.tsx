import { Form, Head, Link } from '@inertiajs/react';
import CustomerController from '@/actions/App/Http/Controllers/Customers/CustomerController';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/customers';
import type { Customer } from '@/types';

export default function CustomerForm({
    customer,
}: {
    customer: Customer | null;
}) {
    const { t } = useTranslation();
    const action = customer
        ? CustomerController.update.form(customer.id)
        : CustomerController.store.form();
    const title = customer
        ? t('Edit :name', { name: customer.name })
        : t('Add customer');

    return (
        <>
            <Head title={title} />
            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4 md:p-6">
                <PageHeader title={title} />
                <Form {...action} className="flex flex-col gap-6">
                    {({ processing, errors }) => (
                        <>
                            <Card>
                                <CardContent className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">
                                            {t('Name')}
                                        </Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={customer?.name}
                                            required
                                            maxLength={100}
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="phone">
                                            {t('Mobile number')}
                                        </Label>
                                        <Input
                                            id="phone"
                                            name="phone"
                                            type="tel"
                                            inputMode="numeric"
                                            maxLength={11}
                                            placeholder="01XXXXXXXXX"
                                            defaultValue={customer?.phone}
                                            required
                                        />
                                        <InputError message={errors.phone} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="alt_phone">
                                            {t('Alternate phone (optional)')}
                                        </Label>
                                        <Input
                                            id="alt_phone"
                                            name="alt_phone"
                                            type="tel"
                                            inputMode="numeric"
                                            maxLength={11}
                                            defaultValue={
                                                customer?.alt_phone ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.alt_phone}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="nid">
                                            {t('NID (optional)')}
                                        </Label>
                                        <Input
                                            id="nid"
                                            name="nid"
                                            inputMode="numeric"
                                            maxLength={17}
                                            defaultValue={customer?.nid ?? ''}
                                        />
                                        <InputError message={errors.nid} />
                                    </div>
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label htmlFor="address">
                                            {t('Address (optional)')}
                                        </Label>
                                        <Input
                                            id="address"
                                            name="address"
                                            maxLength={255}
                                            defaultValue={
                                                customer?.address ?? ''
                                            }
                                        />
                                        <InputError message={errors.address} />
                                    </div>
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label htmlFor="notes">
                                            {t('Notes (optional)')}
                                        </Label>
                                        <Textarea
                                            id="notes"
                                            name="notes"
                                            rows={3}
                                            defaultValue={customer?.notes ?? ''}
                                        />
                                        <InputError message={errors.notes} />
                                    </div>
                                </CardContent>
                            </Card>
                            <div className="flex justify-end gap-2">
                                <Button variant="secondary" asChild>
                                    <Link
                                        href={
                                            customer
                                                ? CustomerController.show(
                                                      customer.id,
                                                  )
                                                : index()
                                        }
                                    >
                                        {t('Cancel')}
                                    </Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {customer
                                        ? t('Save changes')
                                        : t('Add customer')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CustomerForm.layout = {
    breadcrumbs: [{ title: 'Customers', href: index() }],
};
