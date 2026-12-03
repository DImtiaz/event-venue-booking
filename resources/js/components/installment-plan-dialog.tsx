import { useForm } from '@inertiajs/react';
import { CalendarRange, Plus, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import InstallmentController from '@/actions/App/Http/Controllers/Bookings/InstallmentController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import type { BookingDetail, BookingInstallment } from '@/types';

type Row = { due_date: string; amount: string; note: string };

/** Edit the planned due dates and amounts for a booking. */
export function InstallmentPlanDialog({
    booking,
    installments,
}: {
    booking: BookingDetail;
    installments: BookingInstallment[];
}) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);

    const initial = (): Row[] =>
        installments.map((i) => ({
            due_date: i.due_date,
            amount: String(i.amount),
            note: i.note ?? '',
        }));

    const form = useForm<{ installments: Row[] }>({
        installments: initial(),
    });
    const rows = form.data.installments;
    const planned = rows.reduce((sum, r) => sum + (Number(r.amount) || 0), 0);
    const errors = form.errors as Partial<Record<string, string>>;

    const update = (index: number, patch: Partial<Row>) =>
        form.setData(
            'installments',
            rows.map((r, n) => (n === index ? { ...r, ...patch } : r)),
        );

    const onSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.submit(InstallmentController.update(booking.id), {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        });
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (next) {
                    form.setData('installments', initial());
                    form.clearErrors();
                }

                setOpen(next);
            }}
        >
            <DialogTrigger asChild>
                <Button size="sm" variant="outline">
                    <CalendarRange /> {t('Installment plan')}
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-xl">
                <form onSubmit={onSubmit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>{t('Installment plan')}</DialogTitle>
                        <DialogDescription>
                            {t(
                                'Planned due dates for :no. Dates that pass without enough paid are shown as overdue.',
                                { no: booking.booking_no },
                            )}
                        </DialogDescription>
                    </DialogHeader>

                    {rows.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            {t('No installments planned.')}
                        </p>
                    )}

                    <ul className="grid gap-3">
                        {rows.map((row, n) => (
                            <li
                                key={n}
                                className="grid grid-cols-[1fr_1fr_auto] items-start gap-2"
                            >
                                <div className="grid gap-1">
                                    <Input
                                        type="date"
                                        aria-label={t('Due date')}
                                        value={row.due_date}
                                        onChange={(e) =>
                                            update(n, {
                                                due_date: e.target.value,
                                            })
                                        }
                                        required
                                    />
                                    <InputError
                                        message={
                                            errors[`installments.${n}.due_date`]
                                        }
                                    />
                                </div>
                                <div className="grid gap-1">
                                    <Input
                                        type="number"
                                        min={1}
                                        aria-label={t('Amount (৳)')}
                                        placeholder={t('Amount (৳)')}
                                        value={row.amount}
                                        onChange={(e) =>
                                            update(n, {
                                                amount: e.target.value,
                                            })
                                        }
                                        required
                                    />
                                    <InputError
                                        message={
                                            errors[`installments.${n}.amount`]
                                        }
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label={t('Remove')}
                                    onClick={() =>
                                        form.setData(
                                            'installments',
                                            rows.filter((_, i) => i !== n),
                                        )
                                    }
                                >
                                    <Trash2 className="size-4" />
                                </Button>
                            </li>
                        ))}
                    </ul>

                    <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={rows.length >= 12}
                            onClick={() =>
                                form.setData('installments', [
                                    ...rows,
                                    { due_date: '', amount: '', note: '' },
                                ])
                            }
                        >
                            <Plus /> {t('Add installment')}
                        </Button>
                        <span
                            className={
                                planned > booking.total
                                    ? 'text-destructive tabular-nums'
                                    : 'text-muted-foreground tabular-nums'
                            }
                        >
                            {t(':planned of :total planned', {
                                planned: formatTaka(planned),
                                total: formatTaka(booking.total),
                            })}
                        </span>
                    </div>
                    <InputError message={errors.installments} />

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button type="button" variant="secondary">
                                {t('Back')}
                            </Button>
                        </DialogClose>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <Spinner />}
                            {t('Save plan')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
