import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Clock, Users, Wallet } from 'lucide-react';
import { useState } from 'react';
import { AvailabilityChecker } from '@/components/public/availability-checker';
import { HallPhoto } from '@/components/public/hall-photo';
import { Button } from '@/components/ui/button';
import { formatNumber, formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { SHIFT_LABELS } from '@/lib/labels';
import { cn } from '@/lib/utils';
import { home } from '@/routes';
import { create as enquiry } from '@/routes/enquiry';
import type { PublicHall, PublicVenue, ShiftChoice } from '@/types';

type Props = {
    venue: PublicVenue;
    hall: PublicHall;
    shifts: ShiftChoice[];
};

export default function PublicHallPage({ hall, shifts }: Props) {
    const { t } = useTranslation();
    const [active, setActive] = useState(0);

    return (
        <>
            <Head title={hall.name} />
            <div className="mx-auto grid max-w-6xl gap-10 px-4 py-8 sm:px-6 md:py-12">
                <Link
                    href={home()}
                    className="inline-flex w-fit items-center gap-1 text-sm text-muted-foreground hover:underline"
                >
                    <ArrowLeft className="size-4" /> {t('All halls')}
                </Link>

                <div className="grid gap-8 lg:grid-cols-[1.3fr_1fr]">
                    <div className="grid gap-3">
                        <div className="aspect-[16/10] overflow-hidden rounded-xl">
                            <HallPhoto
                                src={hall.photos[active]}
                                name={hall.name}
                            />
                        </div>
                        {hall.photos.length > 1 && (
                            <div className="grid grid-cols-5 gap-2">
                                {hall.photos.map((src, n) => (
                                    <button
                                        key={src}
                                        type="button"
                                        onClick={() => setActive(n)}
                                        aria-label={t('Photo :n', {
                                            n: n + 1,
                                        })}
                                        aria-pressed={active === n}
                                        className={cn(
                                            'aspect-square overflow-hidden rounded-md ring-offset-2 focus-visible:ring-2 focus-visible:ring-rose-700 focus-visible:outline-none',
                                            active === n
                                                ? 'ring-2 ring-rose-700'
                                                : 'opacity-80 hover:opacity-100',
                                        )}
                                    >
                                        <img
                                            src={src}
                                            alt=""
                                            className="size-full object-cover"
                                        />
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="grid content-start gap-5">
                        <h1 className="text-3xl font-semibold tracking-tight">
                            {hall.name}
                        </h1>
                        <dl className="grid gap-3 text-sm">
                            <div className="flex items-center gap-3">
                                <Users className="size-5 text-rose-800 dark:text-rose-300" />
                                <dt className="sr-only">{t('Capacity')}</dt>
                                <dd>
                                    {t('Seats :count', {
                                        count: formatNumber(hall.capacity),
                                    })}
                                </dd>
                            </div>
                            <div className="flex items-center gap-3">
                                <Wallet className="size-5 text-rose-800 dark:text-rose-300" />
                                <dt className="sr-only">{t('Rent')}</dt>
                                <dd>
                                    {t('From :amount per shift', {
                                        amount: formatTaka(hall.base_rent),
                                    })}
                                </dd>
                            </div>
                            {shifts
                                .filter((s) => s.value !== 'full_day')
                                .map((s) => (
                                    <div
                                        key={s.value}
                                        className="flex items-center gap-3"
                                    >
                                        <Clock className="size-5 text-rose-800 dark:text-rose-300" />
                                        <dt>{t(SHIFT_LABELS[s.value])}</dt>
                                        <dd className="text-muted-foreground tabular-nums">
                                            {s.time}
                                        </dd>
                                    </div>
                                ))}
                        </dl>
                        {hall.description && (
                            <p className="whitespace-pre-line text-stone-700 dark:text-stone-300">
                                {hall.description}
                            </p>
                        )}
                        <Button
                            size="lg"
                            className="w-fit bg-rose-800 text-white hover:bg-rose-900"
                            asChild
                        >
                            <Link href={enquiry({ query: { hall: hall.id } })}>
                                {t('Enquire about this hall')} <ArrowRight />
                            </Link>
                        </Button>
                    </div>
                </div>

                <section className="rounded-xl border bg-white p-5 sm:p-6 dark:bg-stone-900">
                    <h2 className="mb-4 text-lg font-semibold">
                        {t('Check a date for :hall', { hall: hall.name })}
                    </h2>
                    <AvailabilityChecker shifts={shifts} hallId={hall.id} />
                </section>
            </div>
        </>
    );
}
