import { Form, Head, Link } from '@inertiajs/react';
import { ImagePlus, X } from 'lucide-react';
import { useState } from 'react';
import HallController from '@/actions/App/Http/Controllers/Admin/HallController';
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
import { index } from '@/routes/admin/halls';
import type { Hall } from '@/types';

type Props = {
    hall: Hall | null;
    maxPhotos: number;
};

export default function HallForm({ hall, maxPhotos }: Props) {
    const { t } = useTranslation();
    const [kept, setKept] = useState(hall?.photos ?? []);
    const [previews, setPreviews] = useState<string[]>([]);

    const action = hall
        ? HallController.update.form(hall.id)
        : HallController.store.form();
    const title = hall ? t('Edit :name', { name: hall.name }) : t('Add hall');
    const slotsLeft = maxPhotos - kept.length;

    return (
        <>
            <Head title={title} />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                <PageHeader title={title} />

                <Form
                    {...action}
                    className="flex flex-col gap-6"
                    encType="multipart/form-data"
                >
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
                                            defaultValue={hall?.name}
                                            required
                                            maxLength={100}
                                        />
                                        <InputError message={errors.name} />
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="capacity">
                                                {t('Capacity (seated)')}
                                            </Label>
                                            <Input
                                                id="capacity"
                                                name="capacity"
                                                type="number"
                                                min={1}
                                                inputMode="numeric"
                                                defaultValue={hall?.capacity}
                                                required
                                            />
                                            <InputError
                                                message={errors.capacity}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="base_rent">
                                                {t('Rent per shift (৳)')}
                                            </Label>
                                            <Input
                                                id="base_rent"
                                                name="base_rent"
                                                type="number"
                                                min={0}
                                                step={500}
                                                inputMode="numeric"
                                                defaultValue={hall?.base_rent}
                                                required
                                            />
                                            <InputError
                                                message={errors.base_rent}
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
                                            rows={4}
                                            defaultValue={
                                                hall?.description ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.description}
                                        />
                                    </div>

                                    <ActiveField
                                        defaultChecked={hall?.is_active ?? true}
                                        hint={t(
                                            'Inactive halls are hidden from the public site and new bookings.',
                                        )}
                                    />
                                </CardContent>
                            </Card>

                            <Card>
                                <CardContent className="grid gap-4">
                                    <div>
                                        <h2 className="font-medium">
                                            {t('Photos')}
                                        </h2>
                                        <p className="text-sm text-muted-foreground">
                                            {t(
                                                'Up to :max photos. JPG, PNG or WebP, 4 MB each.',
                                                { max: maxPhotos },
                                            )}
                                        </p>
                                    </div>

                                    {(kept.length > 0 ||
                                        previews.length > 0) && (
                                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                            {kept.map((photo) => (
                                                <div
                                                    key={photo.path}
                                                    className="group relative aspect-video overflow-hidden rounded-md border"
                                                >
                                                    <input
                                                        type="hidden"
                                                        name="keep_photos[]"
                                                        value={photo.path}
                                                    />
                                                    <img
                                                        src={photo.url}
                                                        alt=""
                                                        className="size-full object-cover"
                                                    />
                                                    <Button
                                                        type="button"
                                                        size="icon"
                                                        variant="secondary"
                                                        className="absolute top-1 right-1 size-7"
                                                        aria-label={t(
                                                            'Remove photo',
                                                        )}
                                                        onClick={() =>
                                                            setKept(
                                                                kept.filter(
                                                                    (p) =>
                                                                        p.path !==
                                                                        photo.path,
                                                                ),
                                                            )
                                                        }
                                                    >
                                                        <X className="size-4" />
                                                    </Button>
                                                </div>
                                            ))}
                                            {previews.map((src) => (
                                                <div
                                                    key={src}
                                                    className="relative aspect-video overflow-hidden rounded-md border border-dashed"
                                                >
                                                    <img
                                                        src={src}
                                                        alt=""
                                                        className="size-full object-cover opacity-80"
                                                    />
                                                    <span className="absolute bottom-1 left-1 rounded bg-background/90 px-1.5 text-xs">
                                                        {t('New')}
                                                    </span>
                                                </div>
                                            ))}
                                        </div>
                                    )}

                                    <div className="grid gap-2">
                                        <Label
                                            htmlFor="photos"
                                            className="flex w-fit cursor-pointer items-center gap-2"
                                        >
                                            <ImagePlus className="size-4" />
                                            {t('Add photos (:left left)', {
                                                left: Math.max(0, slotsLeft),
                                            })}
                                        </Label>
                                        <Input
                                            id="photos"
                                            name="photos[]"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            multiple
                                            disabled={slotsLeft <= 0}
                                            onChange={(event) =>
                                                setPreviews(
                                                    Array.from(
                                                        event.target.files ??
                                                            [],
                                                    ).map((file) =>
                                                        URL.createObjectURL(
                                                            file,
                                                        ),
                                                    ),
                                                )
                                            }
                                        />
                                        <InputError
                                            message={
                                                errors.photos ??
                                                Object.entries(errors).find(
                                                    ([key]) =>
                                                        key.startsWith(
                                                            'photos.',
                                                        ),
                                                )?.[1]
                                            }
                                        />
                                    </div>
                                </CardContent>
                            </Card>

                            <div className="flex justify-end gap-2">
                                <Button variant="secondary" asChild>
                                    <Link href={index()}>{t('Cancel')}</Link>
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {hall
                                        ? t('Save changes')
                                        : t('Create hall')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

HallForm.layout = {
    breadcrumbs: [{ title: 'Halls', href: index() }],
};
