import { Form, Head } from '@inertiajs/react';
import { ImageOff } from 'lucide-react';
import { useState } from 'react';
import VenueSettingsController from '@/actions/App/Http/Controllers/Admin/VenueSettingsController';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/lib/i18n';
import { edit } from '@/routes/admin/venue-settings';
import type { VenueSettings as Settings } from '@/types';

type Field = {
    name: keyof Settings;
    label: string;
    type?: string;
    props?: Record<string, string | number>;
};

function Fields({
    fields,
    settings,
    errors,
}: {
    fields: Field[];
    settings: Settings;
    errors: Partial<Record<string, string>>;
}) {
    const { t } = useTranslation();

    return (
        <>
            {fields.map((field) => (
                <div key={field.name} className="grid gap-2">
                    <Label htmlFor={field.name}>{t(field.label)}</Label>
                    <Input
                        id={field.name}
                        name={field.name}
                        type={field.type ?? 'text'}
                        defaultValue={String(settings[field.name] ?? '')}
                        {...field.props}
                    />
                    <InputError message={errors[field.name]} />
                </div>
            ))}
        </>
    );
}

export default function VenueSettings({ settings }: { settings: Settings }) {
    const { t } = useTranslation();
    const [removeLogo, setRemoveLogo] = useState(false);
    const [preview, setPreview] = useState<string | null>(null);
    const logo = preview ?? (removeLogo ? null : settings.logo_url);

    return (
        <>
            <Head title={t('Settings')} />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('Settings')}
                    description={t(
                        'Venue details used on the public site, receipts and agreements.',
                    )}
                />

                <Form
                    {...VenueSettingsController.update.form()}
                    encType="multipart/form-data"
                    options={{ preserveScroll: true }}
                    onSuccess={() => setPreview(null)}
                    className="flex flex-col gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <Card>
                                <CardHeader>
                                    <CardTitle>{t('Venue')}</CardTitle>
                                </CardHeader>
                                <CardContent className="grid gap-5">
                                    <div className="flex items-center gap-4">
                                        <div className="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-muted">
                                            {logo ? (
                                                <img
                                                    src={logo}
                                                    alt={t('Logo')}
                                                    className="size-full object-contain"
                                                />
                                            ) : (
                                                <ImageOff className="size-6 text-muted-foreground" />
                                            )}
                                        </div>
                                        <div className="grid flex-1 gap-2">
                                            <Label htmlFor="logo">
                                                {t('Logo')}
                                            </Label>
                                            <Input
                                                id="logo"
                                                name="logo"
                                                type="file"
                                                accept="image/jpeg,image/png,image/webp"
                                                onChange={(event) => {
                                                    const file =
                                                        event.target.files?.[0];
                                                    setPreview(
                                                        file
                                                            ? URL.createObjectURL(
                                                                  file,
                                                              )
                                                            : null,
                                                    );
                                                }}
                                            />
                                            {settings.logo_url && (
                                                <div className="flex items-center gap-2">
                                                    <input
                                                        type="hidden"
                                                        name="remove_logo"
                                                        value={
                                                            removeLogo
                                                                ? '1'
                                                                : '0'
                                                        }
                                                    />
                                                    <Checkbox
                                                        id="remove_logo"
                                                        checked={removeLogo}
                                                        onCheckedChange={(v) =>
                                                            setRemoveLogo(
                                                                v === true,
                                                            )
                                                        }
                                                    />
                                                    <Label
                                                        htmlFor="remove_logo"
                                                        className="font-normal"
                                                    >
                                                        {t(
                                                            'Remove current logo',
                                                        )}
                                                    </Label>
                                                </div>
                                            )}
                                            <InputError message={errors.logo} />
                                        </div>
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <Fields
                                            settings={settings}
                                            errors={errors}
                                            fields={[
                                                {
                                                    name: 'venue_name',
                                                    label: 'Venue name (English)',
                                                    props: {
                                                        required: 'required',
                                                    },
                                                },
                                                {
                                                    name: 'venue_name_bn',
                                                    label: 'Venue name (Bangla)',
                                                    props: { lang: 'bn' },
                                                },
                                                {
                                                    name: 'phone',
                                                    label: 'Phone',
                                                    type: 'tel',
                                                    props: {
                                                        inputMode: 'numeric',
                                                        placeholder:
                                                            '01XXXXXXXXX',
                                                    },
                                                },
                                                {
                                                    name: 'address',
                                                    label: 'Address',
                                                },
                                            ]}
                                        />
                                    </div>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle>{t('Shifts')}</CardTitle>
                                    <CardDescription>
                                        {t(
                                            'Each hall can be booked for lunch, dinner or the full day.',
                                        )}
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-5 sm:grid-cols-2">
                                    <Fields
                                        settings={settings}
                                        errors={errors}
                                        fields={[
                                            {
                                                name: 'lunch_start',
                                                label: 'Lunch starts',
                                                type: 'time',
                                            },
                                            {
                                                name: 'lunch_end',
                                                label: 'Lunch ends',
                                                type: 'time',
                                            },
                                            {
                                                name: 'dinner_start',
                                                label: 'Dinner starts',
                                                type: 'time',
                                            },
                                            {
                                                name: 'dinner_end',
                                                label: 'Dinner ends',
                                                type: 'time',
                                            },
                                        ]}
                                    />
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle>
                                        {t('Bookings and receipts')}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="grid gap-5">
                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <Fields
                                            settings={settings}
                                            errors={errors}
                                            fields={[
                                                {
                                                    name: 'vat_percent',
                                                    label: 'VAT %',
                                                    type: 'number',
                                                    props: {
                                                        min: 0,
                                                        max: 50,
                                                        step: 0.5,
                                                    },
                                                },
                                                {
                                                    name: 'tentative_hold_days',
                                                    label: 'Tentative hold (days)',
                                                    type: 'number',
                                                    props: { min: 1, max: 30 },
                                                },
                                            ]}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="receipt_footer">
                                            {t('Receipt footer')}
                                        </Label>
                                        <Textarea
                                            id="receipt_footer"
                                            name="receipt_footer"
                                            rows={3}
                                            defaultValue={
                                                settings.receipt_footer ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.receipt_footer}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="agreement_terms">
                                            {t('Agreement terms')}
                                        </Label>
                                        <Textarea
                                            id="agreement_terms"
                                            name="agreement_terms"
                                            rows={7}
                                            defaultValue={
                                                settings.agreement_terms ?? ''
                                            }
                                        />
                                        <p className="text-xs text-muted-foreground">
                                            {t(
                                                'Printed on the booking agreement, one term per line.',
                                            )}
                                        </p>
                                        <InputError
                                            message={errors.agreement_terms}
                                        />
                                    </div>
                                </CardContent>
                            </Card>

                            <div className="flex justify-end">
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {t('Save settings')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

VenueSettings.layout = {
    breadcrumbs: [{ title: 'Settings', href: edit() }],
};
