import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarCheck2,
    Check,
    HandCoins,
    MessageSquareText,
    Users,
} from 'lucide-react';
import { AvailabilityChecker } from '@/components/public/availability-checker';
import { HallPhoto } from '@/components/public/hall-photo';
import { Button } from '@/components/ui/button';
import { formatNumber, formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create as enquiry } from '@/routes/enquiry';
import { show as hallShow } from '@/routes/halls';
import type {
    PublicHall,
    PublicPackage,
    PublicVenue,
    ShiftChoice,
} from '@/types';

type Props = {
    venue: PublicVenue;
    halls: PublicHall[];
    packages: PublicPackage[];
    shifts: ShiftChoice[];
};

export default function PublicHome({ venue, halls, packages, shifts }: Props) {
    const { t, locale } = useTranslation();
    const venueName =
        locale === 'bn' && venue.name_bn ? venue.name_bn : venue.name;
    const largest = Math.max(0, ...halls.map((h) => h.capacity));

    const steps = [
        {
            icon: MessageSquareText,
            title: t('Send an enquiry'),
            text: t('Pick a free date and shift and tell us about your event.'),
        },
        {
            icon: CalendarCheck2,
            title: t('We hold the date'),
            text: t('We call you back and hold the date while you decide.'),
        },
        {
            icon: HandCoins,
            title: t('Pay the advance'),
            text: t(
                'An advance by cash, bKash, Nagad or bank confirms the booking.',
            ),
        },
    ];

    return (
        <>
            <Head title={venueName} />

            <section className="relative overflow-hidden bg-rose-950 text-rose-50">
                <div
                    aria-hidden
                    className="absolute inset-0 opacity-25"
                    style={{
                        backgroundImage:
                            'radial-gradient(circle at 15% 25%, #f59e0b 0, transparent 35%), radial-gradient(circle at 85% 70%, #be123c 0, transparent 40%)',
                    }}
                />
                <div className="relative mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 md:py-20 lg:grid-cols-[1.1fr_1fr] lg:items-center">
                    <div className="grid gap-5">
                        <p className="text-sm font-medium tracking-wide text-amber-300">
                            {venue.address}
                        </p>
                        <h1 className="text-4xl font-semibold tracking-tight text-balance sm:text-5xl">
                            {t('Weddings, holud, akika and every celebration')}
                        </h1>
                        <p className="max-w-xl text-lg text-rose-100/90">
                            {t(
                                ':count halls for up to :guests guests, with catering packages, decoration and everything in between.',
                                {
                                    count: formatNumber(halls.length),
                                    guests: formatNumber(largest),
                                },
                            )}
                        </p>
                        <div className="flex flex-wrap gap-3">
                            <Button
                                size="lg"
                                className="bg-amber-400 text-rose-950 hover:bg-amber-300"
                                asChild
                            >
                                <Link href={enquiry()}>
                                    {t('Send an enquiry')} <ArrowRight />
                                </Link>
                            </Button>
                            <Button
                                size="lg"
                                variant="outline"
                                className="border-rose-200/40 bg-transparent text-rose-50 hover:bg-rose-900 hover:text-white"
                                asChild
                            >
                                <a href={`tel:${venue.phone}`}>
                                    {t('Call :phone', { phone: venue.phone })}
                                </a>
                            </Button>
                        </div>
                    </div>

                    <div className="rounded-xl bg-stone-50 p-5 text-stone-900 shadow-xl sm:p-6 dark:bg-stone-900 dark:text-stone-100">
                        <h2 className="mb-1 text-lg font-semibold">
                            {t('Is your date free?')}
                        </h2>
                        <p className="mb-4 text-sm text-muted-foreground">
                            {t(
                                'See every hall’s lunch and dinner slots for any date.',
                            )}
                        </p>
                        <AvailabilityChecker shifts={shifts} />
                    </div>
                </div>
            </section>

            <section
                id="halls"
                className="mx-auto max-w-6xl scroll-mt-20 px-4 py-16 sm:px-6"
            >
                <h2 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                    {t('Our halls')}
                </h2>
                <p className="mt-2 text-muted-foreground">
                    {t(
                        'Two shifts a day: lunch and dinner. Book one or the full day.',
                    )}
                </p>
                <div className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {halls.map((hall) => (
                        <Link
                            key={hall.id}
                            href={hallShow(hall.slug)}
                            className="group overflow-hidden rounded-xl border bg-white transition hover:-translate-y-0.5 hover:shadow-lg dark:bg-stone-900"
                        >
                            <div className="aspect-[4/3] overflow-hidden">
                                <HallPhoto
                                    src={hall.photos[0]}
                                    name={hall.name}
                                    className="transition duration-500 group-hover:scale-105"
                                />
                            </div>
                            <div className="grid gap-2 p-5">
                                <h3 className="text-lg font-semibold">
                                    {hall.name}
                                </h3>
                                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <Users className="size-4" />
                                    {t('Seats :count', {
                                        count: formatNumber(hall.capacity),
                                    })}
                                </p>
                                <p className="text-sm">
                                    {t('From :amount per shift', {
                                        amount: formatTaka(hall.base_rent),
                                    })}
                                </p>
                                <span className="mt-1 inline-flex items-center gap-1 text-sm font-medium text-rose-800 dark:text-rose-300">
                                    {t('See the hall')}
                                    <ArrowRight className="size-4 transition group-hover:translate-x-0.5" />
                                </span>
                            </div>
                        </Link>
                    ))}
                </div>
            </section>

            <section
                id="packages"
                className="scroll-mt-20 border-y bg-white dark:bg-stone-900"
            >
                <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                    <h2 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                        {t('Catering packages')}
                    </h2>
                    <p className="mt-2 text-muted-foreground">
                        {t(
                            'Priced per guest. Hall rent and add-ons are separate.',
                        )}
                    </p>
                    <div className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {packages.map((p) => (
                            <article
                                key={p.id}
                                className="flex flex-col rounded-xl border bg-stone-50 p-5 dark:bg-stone-950"
                            >
                                <h3 className="text-lg font-semibold">
                                    {p.name}
                                </h3>
                                <p className="mt-1 text-2xl font-semibold text-rose-800 tabular-nums dark:text-rose-300">
                                    {formatTaka(p.price_per_guest)}
                                    <span className="text-sm font-normal text-muted-foreground">
                                        {' '}
                                        / {t('guest')}
                                    </span>
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {t('Minimum :count guests', {
                                        count: formatNumber(p.min_guests),
                                    })}
                                </p>
                                {p.included_items.length > 0 && (
                                    <ul className="mt-4 grid gap-1.5 text-sm">
                                        {p.included_items.map((item) => (
                                            <li
                                                key={item}
                                                className="flex items-start gap-2"
                                            >
                                                <Check className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                                                {item}
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </article>
                        ))}
                    </div>
                </div>
            </section>

            <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                <h2 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                    {t('How booking works')}
                </h2>
                <ol className="mt-8 grid gap-6 md:grid-cols-3">
                    {steps.map((step, n) => (
                        <li key={step.title} className="grid gap-2">
                            <span className="flex size-10 items-center justify-center rounded-full bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-200">
                                <step.icon className="size-5" />
                            </span>
                            <h3 className="font-semibold">
                                {n + 1}. {step.title}
                            </h3>
                            <p className="text-sm text-muted-foreground">
                                {step.text}
                            </p>
                        </li>
                    ))}
                </ol>
                <Button
                    size="lg"
                    className="mt-10 bg-rose-800 text-white hover:bg-rose-900"
                    asChild
                >
                    <Link href={enquiry()}>
                        {t('Send an enquiry')} <ArrowRight />
                    </Link>
                </Button>
            </section>
        </>
    );
}
