import { Head, Link, useForm } from '@inertiajs/react';
import { CircleAlert, CircleCheck, PartyPopper, Send } from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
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
import { Textarea } from '@/components/ui/textarea';
import { formatNumber } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { EVENT_TYPE_LABELS, SHIFT_LABELS, todayInDhaka } from '@/lib/labels';
import { cn } from '@/lib/utils';
import { availability, home } from '@/routes';
import { store } from '@/routes/enquiry';
import type {
    EventType,
    EventTypeChoice,
    HallAvailability,
    PublicVenue,
    ShiftChoice,
    ShiftOption,
} from '@/types';

type Props = {
    venue: PublicVenue;
    halls: { id: number; name: string; capacity: number }[];
    prefill: {
        date?: string;
        shift?: ShiftOption;
        hall?: number;
        guests?: number;
    };
    sent: boolean;
    shifts: ShiftChoice[];
    eventTypes: EventTypeChoice[];
};

const ANY = 'any';

/** Whether a hall is free for the chosen shift (full day needs both). */
function isFree(h: HallAvailability, shift: ShiftOption): boolean {
    return shift === 'full_day' ? h.lunch && h.dinner : h[shift];
}

export default function PublicEnquiry({
    venue,
    halls,
    prefill,
    sent,
    shifts,
    eventTypes,
}: Props) {
    const { t } = useTranslation();
    const form = useForm({
        name: '',
        phone: '',
        event_date: prefill.date ?? '',
        shift: (prefill.shift ?? 'dinner') as ShiftOption,
        hall_id: prefill.hall ? String(prefill.hall) : '',
        guest_count: prefill.guests ? String(prefill.guests) : '',
        event_type: 'wedding' as EventType,
        message: '',
        website: '',
    });
    const { data, setData, processing, errors } = form;
    const [slots, setSlots] = useState<HallAvailability[] | null>(null);
    const [checking, setChecking] = useState(false);

    // Check as soon as a date is known (including a prefilled one), debounced while typing.
    useEffect(() => {
        if (!data.event_date || data.event_date < todayInDhaka()) {
            setSlots(null);

            return;
        }

        let cancelled = false;
        const timer = setTimeout(() => {
            setChecking(true);
            fetch(
                availability.url({
                    query: {
                        date: data.event_date,
                        guests: data.guest_count || undefined,
                    },
                }),
                { headers: { Accept: 'application/json' } },
            )
                .then((r) => (r.ok ? r.json() : null))
                .then((body: { halls: HallAvailability[] } | null) => {
                    if (!cancelled) {
                        setSlots(body?.halls ?? null);
                    }
                })
                .catch(() => !cancelled && setSlots(null))
                .finally(() => !cancelled && setChecking(false));
        }, 300);

        return () => {
            cancelled = true;
            clearTimeout(timer);
        };
    }, [data.event_date, data.guest_count]);

    // After a successful send, start the next enquiry fresh.
    useEffect(() => {
        if (sent) {
            form.reset();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [sent]);

    const chosen = slots?.find((h) => String(h.id) === data.hall_id);
    const chosenTaken = chosen ? !isFree(chosen, data.shift) : false;
    const chosenTooSmall = chosen ? !chosen.fits : false;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.submit(store(), { preserveScroll: true });
    };

    if (sent) {
        return (
            <>
                <Head title={t('Enquiry sent')} />
                <div className="mx-auto grid max-w-xl justify-items-center gap-4 px-4 py-20 text-center">
                    <PartyPopper className="size-12 text-rose-800 dark:text-rose-300" />
                    <h1 className="text-2xl font-semibold">
                        {t('Thank you! Your enquiry has been sent.')}
                    </h1>
                    <p className="text-muted-foreground">
                        {t(
                            'We will call you soon to talk about your event. For anything urgent, call :phone.',
                            { phone: venue.phone },
                        )}
                    </p>
                    <div className="flex flex-wrap justify-center gap-3">
                        <Button variant="outline" asChild>
                            <Link href={home()}>{t('Back to home')}</Link>
                        </Button>
                        <Button
                            className="bg-rose-800 text-white hover:bg-rose-900"
                            onClick={() =>
                                window.location.assign(window.location.pathname)
                            }
                        >
                            {t('Send another enquiry')}
                        </Button>
                    </div>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title={t('Send an enquiry')} />
            <div className="mx-auto max-w-3xl px-4 py-10 sm:px-6 md:py-14">
                <h1 className="text-3xl font-semibold tracking-tight">
                    {t('Send an enquiry')}
                </h1>
                <p className="mt-2 text-muted-foreground">
                    {t(
                        'Tell us about your event. This is not a booking yet; we will call you to confirm.',
                    )}
                </p>

                <form
                    onSubmit={submit}
                    className="mt-8 grid gap-5 rounded-xl border bg-white p-5 sm:p-6 dark:bg-stone-900"
                >
                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field
                            label={t('Your name')}
                            id="name"
                            error={errors.name}
                        >
                            <Input
                                id="name"
                                value={data.name}
                                onChange={(e) =>
                                    setData('name', e.target.value)
                                }
                                autoComplete="name"
                                required
                            />
                        </Field>
                        <Field
                            label={t('Mobile number')}
                            id="phone"
                            error={errors.phone}
                        >
                            <Input
                                id="phone"
                                type="tel"
                                inputMode="numeric"
                                placeholder="01XXXXXXXXX"
                                value={data.phone}
                                onChange={(e) =>
                                    setData('phone', e.target.value)
                                }
                                autoComplete="tel"
                                required
                            />
                        </Field>
                        <Field
                            label={t('Event date')}
                            id="event_date"
                            error={errors.event_date}
                        >
                            <Input
                                id="event_date"
                                type="date"
                                min={todayInDhaka()}
                                value={data.event_date}
                                onChange={(e) =>
                                    setData('event_date', e.target.value)
                                }
                                required
                            />
                        </Field>
                        <Field
                            label={t('Shift')}
                            id="shift"
                            error={errors.shift}
                        >
                            <Select
                                value={data.shift}
                                onValueChange={(v) =>
                                    setData('shift', v as ShiftOption)
                                }
                            >
                                <SelectTrigger id="shift" className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {shifts.map((s) => (
                                        <SelectItem
                                            key={s.value}
                                            value={s.value}
                                        >
                                            {t(SHIFT_LABELS[s.value])} ·{' '}
                                            {s.time}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </Field>
                        <Field
                            label={t('Guests')}
                            id="guest_count"
                            error={errors.guest_count}
                        >
                            <Input
                                id="guest_count"
                                type="number"
                                inputMode="numeric"
                                min={10}
                                value={data.guest_count}
                                onChange={(e) =>
                                    setData('guest_count', e.target.value)
                                }
                                required
                            />
                        </Field>
                        <Field
                            label={t('Event type')}
                            id="event_type"
                            error={errors.event_type}
                        >
                            <Select
                                value={data.event_type}
                                onValueChange={(v) =>
                                    setData('event_type', v as EventType)
                                }
                            >
                                <SelectTrigger
                                    id="event_type"
                                    className="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {eventTypes.map((e) => (
                                        <SelectItem
                                            key={e.value}
                                            value={e.value}
                                        >
                                            {t(EVENT_TYPE_LABELS[e.value])}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </Field>
                    </div>

                    <Field
                        label={t('Hall')}
                        id="hall_id"
                        error={errors.hall_id}
                    >
                        <Select
                            value={data.hall_id || ANY}
                            onValueChange={(v) =>
                                setData('hall_id', v === ANY ? '' : v)
                            }
                        >
                            <SelectTrigger id="hall_id" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ANY}>
                                    {t('Any hall that fits')}
                                </SelectItem>
                                {halls.map((h) => (
                                    <SelectItem key={h.id} value={String(h.id)}>
                                        {h.name} ·{' '}
                                        {t('Seats :count', {
                                            count: formatNumber(h.capacity),
                                        })}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </Field>

                    {/* Live availability for the chosen date */}
                    {data.event_date && (
                        <div
                            aria-live="polite"
                            className="rounded-lg bg-stone-50 p-3 text-sm dark:bg-stone-950"
                        >
                            {checking || !slots ? (
                                <span className="flex items-center gap-2 text-muted-foreground">
                                    {checking ? (
                                        <>
                                            <Spinner />
                                            {t('Checking availability…')}
                                        </>
                                    ) : (
                                        t(
                                            'Could not check right now. Please try again.',
                                        )
                                    )}
                                </span>
                            ) : chosen ? (
                                <SlotLine
                                    ok={!chosenTaken && !chosenTooSmall}
                                    text={
                                        chosenTaken
                                            ? t(
                                                  ':hall is already booked for that shift. Try another shift, date or hall.',
                                                  { hall: chosen.name },
                                              )
                                            : chosenTooSmall
                                              ? t(
                                                    ':hall seats :count, fewer than your guests.',
                                                    {
                                                        hall: chosen.name,
                                                        count: formatNumber(
                                                            chosen.capacity,
                                                        ),
                                                    },
                                                )
                                              : t(
                                                    ':hall is free for that shift.',
                                                    {
                                                        hall: chosen.name,
                                                    },
                                                )
                                    }
                                />
                            ) : (
                                <ul className="grid gap-1">
                                    {slots.map((h) => (
                                        <li key={h.id}>
                                            <SlotLine
                                                ok={
                                                    isFree(h, data.shift) &&
                                                    h.fits
                                                }
                                                text={`${h.name}: ${
                                                    !h.fits
                                                        ? t('too small')
                                                        : isFree(h, data.shift)
                                                          ? t('free')
                                                          : t('booked')
                                                }`}
                                            />
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    )}

                    <Field
                        label={`${t('Message')} (${t('optional')})`}
                        id="message"
                        error={errors.message}
                    >
                        <Textarea
                            id="message"
                            rows={4}
                            value={data.message}
                            onChange={(e) => setData('message', e.target.value)}
                        />
                    </Field>

                    {/* Honeypot: hidden from people, tempting to bots. */}
                    <div
                        aria-hidden
                        className="absolute -left-[9999px] h-0 overflow-hidden"
                    >
                        <label htmlFor="website">Website</label>
                        <input
                            id="website"
                            name="website"
                            tabIndex={-1}
                            autoComplete="off"
                            value={data.website}
                            onChange={(e) => setData('website', e.target.value)}
                        />
                    </div>

                    <Button
                        type="submit"
                        size="lg"
                        disabled={processing || chosenTaken}
                        className="w-full bg-rose-800 text-white hover:bg-rose-900 sm:w-fit"
                    >
                        {processing ? <Spinner /> : <Send />}
                        {t('Send enquiry')}
                    </Button>
                    {errors.website && <InputError message={errors.website} />}
                </form>
            </div>
        </>
    );
}

function Field({
    label,
    id,
    error,
    children,
}: {
    label: string;
    id: string;
    error?: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid gap-1.5">
            <Label htmlFor={id}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

function SlotLine({ ok, text }: { ok: boolean; text: string }) {
    const Icon = ok ? CircleCheck : CircleAlert;

    return (
        <span
            className={cn(
                'flex items-center gap-2',
                ok
                    ? 'text-emerald-700 dark:text-emerald-400'
                    : 'text-amber-800 dark:text-amber-300',
            )}
        >
            <Icon className="size-4 shrink-0" />
            {text}
        </span>
    );
}
