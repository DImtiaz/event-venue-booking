import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import PaymentController from '@/actions/App/Http/Controllers/Payments/PaymentController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { PAYMENT_METHOD_LABELS, todayInDhaka } from '@/lib/labels';
import type { BookingDetail, BookingPayment, PaymentMethod } from '@/types';

type Props = {
    booking: BookingDetail;
    /** The payment being edited; leave out to add a new one. */
    payment?: BookingPayment;
    trigger: ReactNode;
};

const METHODS = Object.keys(PAYMENT_METHOD_LABELS) as PaymentMethod[];

/** Add or edit a payment on a booking. */
export function PaymentDialog({ booking, payment, trigger }: Props) {
    const { t } = useTranslation();
    const { auth } = usePage().props;
    const [open, setOpen] = useState(false);

    // Room left on the booking, not counting the payment being edited.
    const room = booking.due + (payment?.amount ?? 0);

    const form = useForm({
        amount: payment ? String(payment.amount) : room > 0 ? String(room) : '',
        method: (payment?.method ?? 'cash') as PaymentMethod,
        transaction_ref: payment?.transaction_ref ?? '',
        paid_on: payment?.paid_on ?? todayInDhaka(),
        note: payment?.note ?? '',
        confirm_booking: !payment && booking.status === 'tentative',
        allow_overpayment: false,
    });
    const { data, setData, processing, errors } = form;
    const over = Number(data.amount) > room;

    const onSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.submit(
            payment
                ? PaymentController.update(payment.id)
                : PaymentController.store(booking.id),
            {
                preserveScroll: true,
                onSuccess: () => {
                    setOpen(false);

                    if (!payment) {
                        form.reset();
                    }
                },
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <form onSubmit={onSubmit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {payment
                                ? t('Edit payment :no', {
                                      no: payment.receipt_no,
                                  })
                                : t('Record payment')}
                        </DialogTitle>
                        <DialogDescription>
                            {t(':no · due :amount', {
                                no: booking.booking_no,
                                amount: formatTaka(room),
                            })}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="amount">{t('Amount (৳)')}</Label>
                            <Input
                                id="amount"
                                type="number"
                                inputMode="numeric"
                                min={1}
                                value={data.amount}
                                onChange={(e) =>
                                    setData('amount', e.target.value)
                                }
                                required
                                autoFocus
                            />
                            <InputError message={errors.amount} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="paid_on">{t('Date')}</Label>
                            <Input
                                id="paid_on"
                                type="date"
                                max={todayInDhaka()}
                                value={data.paid_on}
                                onChange={(e) =>
                                    setData('paid_on', e.target.value)
                                }
                                required
                            />
                            <InputError message={errors.paid_on} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="method">{t('Method')}</Label>
                            <Select
                                value={data.method}
                                onValueChange={(v) =>
                                    setData('method', v as PaymentMethod)
                                }
                            >
                                <SelectTrigger id="method" className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {METHODS.map((m) => (
                                        <SelectItem key={m} value={m}>
                                            {t(PAYMENT_METHOD_LABELS[m])}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.method} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="transaction_ref">
                                {data.method === 'cheque'
                                    ? t('Cheque number')
                                    : t('Transaction ref')}
                                {data.method === 'cash' && (
                                    <span className="text-muted-foreground">
                                        {' '}
                                        ({t('optional')})
                                    </span>
                                )}
                            </Label>
                            <Input
                                id="transaction_ref"
                                value={data.transaction_ref}
                                onChange={(e) =>
                                    setData('transaction_ref', e.target.value)
                                }
                                required={data.method !== 'cash'}
                            />
                            <InputError message={errors.transaction_ref} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="note">
                            {t('Note')}{' '}
                            <span className="text-muted-foreground">
                                ({t('optional')})
                            </span>
                        </Label>
                        <Input
                            id="note"
                            value={data.note}
                            onChange={(e) => setData('note', e.target.value)}
                        />
                        <InputError message={errors.note} />
                    </div>

                    {!payment && booking.status === 'tentative' && (
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="confirm_booking"
                                checked={data.confirm_booking}
                                onCheckedChange={(v) =>
                                    setData('confirm_booking', v === true)
                                }
                            />
                            <Label htmlFor="confirm_booking">
                                {t('Confirm the booking with this advance')}
                            </Label>
                        </div>
                    )}

                    {over && auth.can.admin && (
                        <div className="flex items-center gap-2 rounded-md bg-amber-50 p-2 text-amber-900 dark:bg-amber-950 dark:text-amber-100">
                            <Checkbox
                                id="allow_overpayment"
                                checked={data.allow_overpayment}
                                onCheckedChange={(v) =>
                                    setData('allow_overpayment', v === true)
                                }
                            />
                            <Label htmlFor="allow_overpayment">
                                {t('Allow overpayment')}
                            </Label>
                        </div>
                    )}

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button type="button" variant="secondary">
                                {t('Back')}
                            </Button>
                        </DialogClose>
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            {payment ? t('Save changes') : t('Record payment')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
