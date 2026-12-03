import { Link } from '@inertiajs/react';
import { CalendarSearch, CircleCheck, CircleX } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatNumber } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { formatDate, todayInDhaka } from '@/lib/labels';
import { cn } from '@/lib/utils';
import { availability } from '@/routes';
import { create as enquiry } from '@/routes/enquiry';
import type { HallAvailability, ShiftChoice } from '@/types';

type Result = { date: string; halls: HallAvailability[] };

/** Pick a date (and guest count) and see which halls are free for lunch or dinner. */
export function AvailabilityChecker({
    shifts,
    hallId,
    className,
}: {
    shifts: ShiftChoice[];
    /** Limit the check to one hall (on a hall's own page). */
    hallId?: number;
    className?: string;
}) {
    const { t, locale } = useTranslation();
    const [date, setDate] = useState('');
    const [guests, setGuests] = useState('');
    const [result, setResult] = useState<Result | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [loading, setLoading] = useState(false);

    const timeOf = (shift: 'lunch' | 'dinner') =>
        shifts.find((s) => s.value === shift)?.time ?? '';

    const check = async (e: FormEvent) => {
        e.preventDefault();

        if (!date) {
            return;
        }

        setLoading(true);
        setError(null);

        try {
            const response = await fetch(
                availability.url({
                    query: {
                        date,
                        guests: guests || undefined,
                        hall: hallId,
                    },
                }),
                { headers: { Accept: 'application/json' } },
            );

            if (response.status === 429) {
                setError(t('Too many checks. Please wait a minute.'));

                return;
            }

            if (!response.ok) {
                setError(t('Choose today or a later date.'));

                return;
            }

            setResult((await response.json()) as Result);
        } catch {
            setError(t('Could not check right now. Please try again.'));
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className={cn('grid gap-4', className)}>
            <form
                onSubmit={check}
                className="grid gap-3 sm:grid-cols-[1fr_9rem_auto] sm:items-end"
            >
                <div className="grid gap-1.5">
                    <Label htmlFor="check-date">{t('Event date')}</Label>
                    <Input
                        id="check-date"
                        type="date"
                        min={todayInDhaka()}
                        value={date}
                        onChange={(e) => setDate(e.target.value)}
                        required
                        className="bg-white dark:bg-stone-900"
                    />
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor="check-guests">
                        {t('Guests')}{' '}
                        <span className="text-muted-foreground">
                            ({t('optional')})
                        </span>
                    </Label>
                    <Input
                        id="check-guests"
                        type="number"
                        min={1}
                        inputMode="numeric"
                        value={guests}
                        onChange={(e) => setGuests(e.target.value)}
                        className="bg-white dark:bg-stone-900"
                    />
                </div>
                <Button
                    type="submit"
                    disabled={loading || !date}
                    className="bg-rose-800 text-white hover:bg-rose-900"
                >
                    {loading ? <Spinner /> : <CalendarSearch />}
                    {t('Check availability')}
                </Button>
            </form>

            {error && (
                <p className="text-sm text-destructive" role="alert">
                    {error}
                </p>
            )}

            {result && (
                <div aria-live="polite" className="grid gap-3">
                    <p className="text-sm font-medium">
                        {formatDate(result.date, locale)}
                    </p>
                    <ul className="grid gap-2">
                        {result.halls.map((h) => (
                            <li
                                key={h.id}
                                className={cn(
                                    'grid gap-2 rounded-lg border bg-white p-3 sm:grid-cols-[1fr_auto_auto] sm:items-center dark:bg-stone-900',
                                    !h.fits && 'opacity-60',
                                )}
                            >
                                <div>
                                    <p className="font-medium">{h.name}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {h.fits
                                            ? t('Seats :count', {
                                                  count: formatNumber(
                                                      h.capacity,
                                                  ),
                                              })
                                            : t(
                                                  'Seats :count, too small for your guests',
                                                  {
                                                      count: formatNumber(
                                                          h.capacity,
                                                      ),
                                                  },
                                              )}
                                    </p>
                                </div>
                                {(['lunch', 'dinner'] as const).map((shift) => {
                                    const free = h[shift];
                                    const label = `${t(shift === 'lunch' ? 'Lunch' : 'Dinner')} · ${timeOf(shift)}`;

                                    return free && h.fits ? (
                                        <Link
                                            key={shift}
                                            href={enquiry({
                                                query: {
                                                    date: result.date,
                                                    shift,
                                                    hall: h.id,
                                                    guests: guests || undefined,
                                                },
                                            })}
                                            className="flex items-center gap-1.5 rounded-md border border-emerald-300 bg-emerald-50 px-2.5 py-1.5 text-sm text-emerald-900 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100"
                                        >
                                            <CircleCheck className="size-4" />
                                            {label}
                                        </Link>
                                    ) : (
                                        <span
                                            key={shift}
                                            className="flex items-center gap-1.5 rounded-md border px-2.5 py-1.5 text-sm text-muted-foreground"
                                        >
                                            <CircleX className="size-4" />
                                            {label}
                                            {!free && (
                                                <span className="sr-only">
                                                    {t('Booked')}
                                                </span>
                                            )}
                                        </span>
                                    );
                                })}
                            </li>
                        ))}
                    </ul>
                    <p className="text-xs text-muted-foreground">
                        {t(
                            'Green slots are free. Tap one to send an enquiry for it.',
                        )}
                    </p>
                </div>
            )}
        </div>
    );
}
