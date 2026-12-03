import { Head, Link, useForm } from '@inertiajs/react';
import { CircleAlert, CircleCheck, UserCheck } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import type { ReactNode } from 'react';
import BookingController from '@/actions/App/Http/Controllers/Bookings/BookingController';
import BookingQuoteController from '@/actions/App/Http/Controllers/Bookings/BookingQuoteController';
import CustomerLookupController from '@/actions/App/Http/Controllers/Customers/CustomerLookupController';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useDebouncedEffect } from '@/hooks/use-debounced-effect';
import { formatNumber, formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { SHIFT_LABELS } from '@/lib/labels';
import { cn } from '@/lib/utils';
import { index } from '@/routes/bookings';
import type {
    AddonChoice,
    BookingStatus,
    CustomerInput,
    EventType,
    EventTypeChoice,
    HallChoice,
    PackageChoice,
    PriceBreakdown,
    ShiftChoice,
    ShiftOption,
} from '@/types';

type AddonLine = { id: number; quantity: number };

type BookingForm = {
    customer: CustomerInput;
    hall_id: string;
    event_date: string;
    shift: ShiftOption;
    event_type: EventType;
    package_id: string;
    guest_count: string;
    addons: AddonLine[];
    discount: string;
    notes: string;
};

type ExistingBooking = {
    id: number;
    booking_no: string;
    status: BookingStatus;
    customer: CustomerInput;
    hall_id: number;
    event_date: string;
    shift: ShiftOption;
    event_type: EventType;
    package_id: number | null;
    guest_count: number;
    addons: AddonLine[];
    discount: number;
    notes: string | null;
};

type Props = {
    booking: ExistingBooking | null;
    prefill: { hall_id?: string; event_date?: string; shift?: string };
    halls: HallChoice[];
    packages: PackageChoice[];
    addons: AddonChoice[];
    shifts: ShiftChoice[];
    eventTypes: EventTypeChoice[];
};

type Quote = {
    breakdown: PriceBreakdown;
    availability: Record<'lunch' | 'dinner', boolean> | null;
};

type FoundCustomer = CustomerInput & { id: number; bookings_count: number };

const NONE = 'none';
const PHONE = /^01[3-9]\d{8}$/;
const SHIFT_VALUES: ShiftOption[] = ['lunch', 'dinner', 'full_day'];

function getJson<T>(url: string): Promise<T> {
    return fetch(url, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    }).then((r) => {
        if (!r.ok) {
            throw new Error(String(r.status));
        }

        return r.json() as Promise<T>;
    });
}

function Field({
    id,
    label,
    error,
    children,
    hint,
}: {
    id: string;
    label: string;
    error?: string;
    children: ReactNode;
    hint?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            {children}
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}

function initialData(
    booking: ExistingBooking | null,
    prefill: Props['prefill'],
): BookingForm {
    if (booking) {
        return {
            customer: booking.customer,
            hall_id: String(booking.hall_id),
            event_date: booking.event_date,
            shift: booking.shift,
            event_type: booking.event_type,
            package_id: booking.package_id ? String(booking.package_id) : '',
            guest_count: String(booking.guest_count),
            addons: booking.addons,
            discount: booking.discount ? String(booking.discount) : '',
            notes: booking.notes ?? '',
        };
    }

    return {
        customer: { phone: '', name: '', alt_phone: '', address: '', nid: '' },
        hall_id: prefill.hall_id ?? '',
        event_date: prefill.event_date ?? '',
        shift: SHIFT_VALUES.includes(prefill.shift as ShiftOption)
            ? (prefill.shift as ShiftOption)
            : 'dinner',
        event_type: 'wedding',
        package_id: '',
        guest_count: '',
        addons: [],
        discount: '',
        notes: '',
    };
}

export default function BookingFormPage({
    booking,
    prefill,
    halls,
    packages,
    addons,
    shifts,
    eventTypes,
}: Props) {
    const { t } = useTranslation();
    const form = useForm<BookingForm>(initialData(booking, prefill));
    const { data, setData, errors, processing } = form;
    const err = errors as Partial<Record<string, string>>;

    const [quote, setQuote] = useState<Quote | null>(null);
    const [quoting, setQuoting] = useState(false);
    const [found, setFound] = useState<FoundCustomer | null>(null);

    const hall = halls.find((h) => String(h.id) === data.hall_id);
    const pkg = packages.find((p) => String(p.id) === data.package_id);
    const guests = Number(data.guest_count) || 0;
    const title = booking
        ? t('Edit booking :no', { no: booking.booking_no })
        : t('New booking');

    // Look the phone up once it is a full BD number, and auto-fill a returning customer.
    useEffect(() => {
        const phone = data.customer.phone;

        if (!PHONE.test(phone)) {
            setFound(null);

            return;
        }

        let cancelled = false;
        getJson<{ customer: FoundCustomer | null }>(
            CustomerLookupController.url({ query: { phone } }),
        )
            .then(({ customer }) => {
                if (cancelled) {
                    return;
                }

                setFound(customer);

                if (customer && !booking) {
                    setData('customer', {
                        phone,
                        name: customer.name,
                        alt_phone: customer.alt_phone ?? '',
                        address: customer.address ?? '',
                        nid: customer.nid ?? '',
                    });
                }
            })
            .catch(() => setFound(null));

        return () => {
            cancelled = true;
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [data.customer.phone]);

    const quoteKey = JSON.stringify([
        data.hall_id,
        data.event_date,
        data.shift,
        data.package_id,
        data.guest_count,
        data.addons,
        data.discount,
    ]);

    const fetchQuote = () => {
        if (!data.hall_id) {
            setQuote(null);

            return;
        }

        const params = new URLSearchParams({
            hall_id: data.hall_id,
            shift: data.shift,
            guest_count: String(guests),
            discount: String(Number(data.discount) || 0),
        });

        if (data.event_date) params.set('event_date', data.event_date);
        if (data.package_id) params.set('package_id', data.package_id);
        if (booking) params.set('booking', String(booking.id));
        data.addons.forEach((a, i) => {
            params.set(`addons[${i}][id]`, String(a.id));
            params.set(`addons[${i}][quantity]`, String(a.quantity));
        });

        setQuoting(true);
        getJson<Quote>(`${BookingQuoteController.url()}?${params.toString()}`)
            .then(setQuote)
            .catch(() => setQuote(null))
            .finally(() => setQuoting(false));
    };

    useEffect(fetchQuote, []); // eslint-disable-line react-hooks/exhaustive-deps
    useDebouncedEffect(fetchQuote, [quoteKey], 300);

    const shiftFree = (option: ShiftOption): boolean | null => {
        const a = quote?.availability;

        if (!a) {
            return null;
        }

        return option === 'full_day' ? a.lunch && a.dinner : a[option];
    };

    const chosenFree = shiftFree(data.shift);

    const toggleAddon = (addon: AddonChoice, checked: boolean) => {
        setData(
            'addons',
            checked
                ? [...data.addons, { id: addon.id, quantity: 1 }]
                : data.addons.filter((a) => a.id !== addon.id),
        );
    };

    const setQuantity = (id: number, quantity: number) => {
        setData(
            'addons',
            data.addons.map((a) =>
                a.id === id ? { ...a, quantity: Math.max(1, quantity) } : a,
            ),
        );
    };

    const setCustomer = (key: keyof CustomerInput, value: string) =>
        setData('customer', { ...data.customer, [key]: value });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true };

        if (booking) {
            form.put(BookingController.update.url(booking.id), options);
        } else {
            form.post(BookingController.store.url(), options);
        }
    };

    const guestHint = useMemo(() => {
        const parts: string[] = [];
        if (hall)
            parts.push(
                t('Seats up to :count', { count: formatNumber(hall.capacity) }),
            );
        if (pkg?.min_guests)
            parts.push(t('Package minimum :count', { count: pkg.min_guests }));

        return parts.join(' · ') || undefined;
    }, [hall, pkg, t]);

    const b = quote?.breakdown;

    return (
        <>
            <Head title={title} />
            <form onSubmit={submit} className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={title}
                    description={
                        booking
                            ? undefined
                            : t(
                                  'New bookings are held as tentative until an advance is paid.',
                              )
                    }
                    actions={booking && <StatusBadge status={booking.status} />}
                />

                <div className="grid items-start gap-6 lg:grid-cols-[1fr_22rem]">
                    <div className="flex flex-col gap-6">
                        <Card>
                            <CardHeader>
                                <CardTitle>{t('Customer')}</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-5 sm:grid-cols-2">
                                <Field
                                    id="phone"
                                    label={t('Mobile number')}
                                    error={err['customer.phone']}
                                >
                                    <Input
                                        id="phone"
                                        type="tel"
                                        inputMode="numeric"
                                        autoComplete="off"
                                        placeholder="01XXXXXXXXX"
                                        maxLength={11}
                                        value={data.customer.phone}
                                        onChange={(e) =>
                                            setCustomer(
                                                'phone',
                                                e.target.value.replace(
                                                    /\D/g,
                                                    '',
                                                ),
                                            )
                                        }
                                        autoFocus={!booking}
                                        required
                                    />
                                    {found && (
                                        <p className="flex items-center gap-1.5 text-xs text-emerald-700 dark:text-emerald-400">
                                            <UserCheck className="size-3.5" />
                                            {t(
                                                'Returning customer · :count bookings',
                                                { count: found.bookings_count },
                                            )}
                                        </p>
                                    )}
                                </Field>
                                <Field
                                    id="name"
                                    label={t('Name')}
                                    error={err['customer.name']}
                                >
                                    <Input
                                        id="name"
                                        value={data.customer.name}
                                        onChange={(e) =>
                                            setCustomer('name', e.target.value)
                                        }
                                        required
                                        maxLength={100}
                                    />
                                </Field>
                                <Field
                                    id="alt_phone"
                                    label={t('Alternate phone (optional)')}
                                    error={err['customer.alt_phone']}
                                >
                                    <Input
                                        id="alt_phone"
                                        type="tel"
                                        inputMode="numeric"
                                        maxLength={11}
                                        value={data.customer.alt_phone ?? ''}
                                        onChange={(e) =>
                                            setCustomer(
                                                'alt_phone',
                                                e.target.value.replace(
                                                    /\D/g,
                                                    '',
                                                ),
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    id="nid"
                                    label={t('NID (optional)')}
                                    error={err['customer.nid']}
                                >
                                    <Input
                                        id="nid"
                                        inputMode="numeric"
                                        maxLength={17}
                                        value={data.customer.nid ?? ''}
                                        onChange={(e) =>
                                            setCustomer(
                                                'nid',
                                                e.target.value.replace(
                                                    /\D/g,
                                                    '',
                                                ),
                                            )
                                        }
                                    />
                                </Field>
                                <div className="sm:col-span-2">
                                    <Field
                                        id="address"
                                        label={t('Address (optional)')}
                                        error={err['customer.address']}
                                    >
                                        <Input
                                            id="address"
                                            value={data.customer.address ?? ''}
                                            onChange={(e) =>
                                                setCustomer(
                                                    'address',
                                                    e.target.value,
                                                )
                                            }
                                            maxLength={255}
                                        />
                                    </Field>
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>{t('Event')}</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-5 sm:grid-cols-2">
                                <Field
                                    id="hall_id"
                                    label={t('Hall')}
                                    error={err.hall_id}
                                >
                                    <Select
                                        value={data.hall_id}
                                        onValueChange={(v) =>
                                            setData('hall_id', v)
                                        }
                                    >
                                        <SelectTrigger id="hall_id">
                                            <SelectValue
                                                placeholder={t('Choose a hall')}
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {halls.map((h) => (
                                                <SelectItem
                                                    key={h.id}
                                                    value={String(h.id)}
                                                >
                                                    {h.name} ·{' '}
                                                    {formatTaka(h.base_rent)}/
                                                    {t('shift')}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </Field>
                                <Field
                                    id="event_date"
                                    label={t('Event date')}
                                    error={err.event_date}
                                >
                                    <Input
                                        id="event_date"
                                        type="date"
                                        value={data.event_date}
                                        onChange={(e) =>
                                            setData(
                                                'event_date',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                </Field>

                                <fieldset className="grid gap-2 sm:col-span-2">
                                    <legend className="mb-2 text-sm font-medium">
                                        {t('Shift')}
                                    </legend>
                                    <div
                                        className="grid gap-2 sm:grid-cols-3"
                                        role="radiogroup"
                                    >
                                        {shifts.map((s) => {
                                            const free = shiftFree(s.value);
                                            const selected =
                                                data.shift === s.value;

                                            return (
                                                <button
                                                    key={s.value}
                                                    type="button"
                                                    role="radio"
                                                    aria-checked={selected}
                                                    onClick={() =>
                                                        setData(
                                                            'shift',
                                                            s.value,
                                                        )
                                                    }
                                                    className={cn(
                                                        'flex flex-col items-start rounded-lg border p-3 text-left text-sm transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                                                        selected
                                                            ? 'border-primary bg-primary/5 ring-1 ring-primary'
                                                            : 'hover:bg-muted/50',
                                                    )}
                                                >
                                                    <span className="font-medium">
                                                        {t(
                                                            SHIFT_LABELS[
                                                                s.value
                                                            ],
                                                        )}
                                                    </span>
                                                    <span className="text-xs text-muted-foreground tabular-nums">
                                                        {s.time}
                                                    </span>
                                                    {free !== null && (
                                                        <span
                                                            className={cn(
                                                                'mt-1 text-xs font-medium',
                                                                free
                                                                    ? 'text-emerald-700 dark:text-emerald-400'
                                                                    : 'text-destructive',
                                                            )}
                                                        >
                                                            {free
                                                                ? t('Available')
                                                                : t('Booked')}
                                                        </span>
                                                    )}
                                                </button>
                                            );
                                        })}
                                    </div>
                                    <InputError message={err.shift} />
                                </fieldset>

                                <Field
                                    id="event_type"
                                    label={t('Event type')}
                                    error={err.event_type}
                                >
                                    <Select
                                        value={data.event_type}
                                        onValueChange={(v) =>
                                            setData(
                                                'event_type',
                                                v as EventType,
                                            )
                                        }
                                    >
                                        <SelectTrigger id="event_type">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {eventTypes.map((e) => (
                                                <SelectItem
                                                    key={e.value}
                                                    value={e.value}
                                                >
                                                    {t(e.label)}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </Field>
                                <Field
                                    id="guest_count"
                                    label={t('Guests')}
                                    error={err.guest_count}
                                    hint={guestHint}
                                >
                                    <Input
                                        id="guest_count"
                                        type="number"
                                        inputMode="numeric"
                                        min={1}
                                        max={hall?.capacity}
                                        value={data.guest_count}
                                        onChange={(e) =>
                                            setData(
                                                'guest_count',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                </Field>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>
                                    {t('Catering and extras')}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-5">
                                <Field
                                    id="package_id"
                                    label={t('Package')}
                                    error={err.package_id}
                                >
                                    <Select
                                        value={data.package_id || NONE}
                                        onValueChange={(v) =>
                                            setData(
                                                'package_id',
                                                v === NONE ? '' : v,
                                            )
                                        }
                                    >
                                        <SelectTrigger id="package_id">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value={NONE}>
                                                {t('No catering package')}
                                            </SelectItem>
                                            {packages.map((p) => (
                                                <SelectItem
                                                    key={p.id}
                                                    value={String(p.id)}
                                                >
                                                    {p.name} ·{' '}
                                                    {formatTaka(
                                                        p.price_per_guest,
                                                    )}
                                                    /{t('guest')}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </Field>

                                <fieldset className="grid gap-2">
                                    <legend className="mb-2 text-sm font-medium">
                                        {t('Add-ons')}
                                    </legend>
                                    <div className="grid gap-2 sm:grid-cols-2">
                                        {addons.map((addon) => {
                                            const line = data.addons.find(
                                                (a) => a.id === addon.id,
                                            );
                                            const id = `addon-${addon.id}`;

                                            return (
                                                <div
                                                    key={addon.id}
                                                    className={cn(
                                                        'flex items-center gap-3 rounded-lg border p-3',
                                                        line &&
                                                            'border-primary/50 bg-primary/5',
                                                    )}
                                                >
                                                    <Checkbox
                                                        id={id}
                                                        checked={
                                                            line !== undefined
                                                        }
                                                        onCheckedChange={(v) =>
                                                            toggleAddon(
                                                                addon,
                                                                v === true,
                                                            )
                                                        }
                                                    />
                                                    <Label
                                                        htmlFor={id}
                                                        className="flex-1 cursor-pointer font-normal"
                                                    >
                                                        <span className="block font-medium">
                                                            {addon.name}
                                                        </span>
                                                        <span className="text-xs text-muted-foreground">
                                                            {formatTaka(
                                                                addon.price,
                                                            )}{' '}
                                                            /{' '}
                                                            {addon.price_type ===
                                                            'per_guest'
                                                                ? t('guest')
                                                                : t('unit')}
                                                        </span>
                                                    </Label>
                                                    {line &&
                                                        addon.price_type ===
                                                            'fixed' && (
                                                            <Input
                                                                type="number"
                                                                min={1}
                                                                max={100}
                                                                aria-label={t(
                                                                    'Quantity of :name',
                                                                    {
                                                                        name: addon.name,
                                                                    },
                                                                )}
                                                                className="h-8 w-16"
                                                                value={
                                                                    line.quantity
                                                                }
                                                                onChange={(e) =>
                                                                    setQuantity(
                                                                        addon.id,
                                                                        Number(
                                                                            e
                                                                                .target
                                                                                .value,
                                                                        ),
                                                                    )
                                                                }
                                                            />
                                                        )}
                                                </div>
                                            );
                                        })}
                                    </div>
                                    <InputError
                                        message={
                                            Object.entries(err).find(([k]) =>
                                                k.startsWith('addons'),
                                            )?.[1]
                                        }
                                    />
                                </fieldset>

                                <div className="grid gap-5 sm:grid-cols-2">
                                    <Field
                                        id="discount"
                                        label={t('Discount (৳)')}
                                        error={err.discount}
                                    >
                                        <Input
                                            id="discount"
                                            type="number"
                                            inputMode="numeric"
                                            min={0}
                                            step={500}
                                            value={data.discount}
                                            onChange={(e) =>
                                                setData(
                                                    'discount',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                </div>

                                <Field
                                    id="notes"
                                    label={t('Notes (optional)')}
                                    error={err.notes}
                                >
                                    <Textarea
                                        id="notes"
                                        rows={3}
                                        value={data.notes}
                                        onChange={(e) =>
                                            setData('notes', e.target.value)
                                        }
                                        maxLength={1000}
                                    />
                                </Field>
                            </CardContent>
                        </Card>
                    </div>

                    <Card className="lg:sticky lg:top-4">
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>{t('Price')}</CardTitle>
                            {quoting && <Spinner />}
                        </CardHeader>
                        <CardContent className="grid gap-4 text-sm">
                            {chosenFree === false && (
                                <p className="flex items-start gap-2 rounded-md bg-destructive/10 p-2 text-destructive">
                                    <CircleAlert className="mt-0.5 size-4 shrink-0" />
                                    {t(
                                        'This hall is already booked for that shift. Pick another shift, date or hall.',
                                    )}
                                </p>
                            )}
                            {chosenFree === true && (
                                <p className="flex items-center gap-2 text-emerald-700 dark:text-emerald-400">
                                    <CircleCheck className="size-4" />
                                    {t('Hall is free for this shift')}
                                </p>
                            )}

                            {!b ? (
                                <p className="text-muted-foreground">
                                    {t('Choose a hall to see the price.')}
                                </p>
                            ) : (
                                <dl className="grid gap-2" aria-live="polite">
                                    <Row
                                        label={`${t('Hall rent')} × ${b.hall.shifts}`}
                                        value={b.hall.amount}
                                    />
                                    {b.package && (
                                        <Row
                                            label={`${b.package.name} × ${formatNumber(b.package.guests)}`}
                                            value={b.package.amount}
                                        />
                                    )}
                                    {b.addons.map((a) => (
                                        <Row
                                            key={a.addon_id}
                                            label={
                                                a.quantity > 1
                                                    ? `${a.name} × ${formatNumber(a.quantity)}`
                                                    : a.name
                                            }
                                            value={a.amount}
                                        />
                                    ))}
                                    <Separator />
                                    <Row
                                        label={t('Subtotal')}
                                        value={b.subtotal}
                                    />
                                    {b.vat_amount > 0 && (
                                        <Row
                                            label={t('VAT :percent%', {
                                                percent: b.vat_percent,
                                            })}
                                            value={b.vat_amount}
                                        />
                                    )}
                                    {b.discount > 0 && (
                                        <Row
                                            label={t('Discount')}
                                            value={-b.discount}
                                        />
                                    )}
                                    <Separator />
                                    <div className="flex items-baseline justify-between">
                                        <dt className="font-medium">
                                            {t('Total')}
                                        </dt>
                                        <dd className="text-2xl font-semibold tabular-nums">
                                            {formatTaka(b.total)}
                                        </dd>
                                    </div>
                                </dl>
                            )}

                            <div className="flex flex-col gap-2 pt-2">
                                <Button
                                    type="submit"
                                    disabled={
                                        processing || chosenFree === false
                                    }
                                >
                                    {processing && <Spinner />}
                                    {booking
                                        ? t('Save changes')
                                        : t('Hold as tentative')}
                                </Button>
                                <Button type="button" variant="ghost" asChild>
                                    <Link href={index()}>{t('Cancel')}</Link>
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </form>
        </>
    );
}

function Row({ label, value }: { label: string; value: number }) {
    return (
        <div className="flex justify-between gap-4">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="tabular-nums">
                {value < 0 ? `−${formatTaka(-value)}` : formatTaka(value)}
            </dd>
        </div>
    );
}

BookingFormPage.layout = {
    breadcrumbs: [{ title: 'Bookings', href: index() }],
};
