import { router, useForm } from '@inertiajs/react';
import { BadgeCheck, CalendarCheck2, Ban } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import BookingStatusController from '@/actions/App/Http/Controllers/Bookings/BookingStatusController';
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
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { formatTaka } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import type { BookingActions, BookingDetail } from '@/types';

/** A button that asks before posting a simple status change. */
function ConfirmStep({
    trigger,
    title,
    description,
    confirmLabel,
    url,
}: {
    trigger: ReactNode;
    title: string;
    description: string;
    confirmLabel: string;
    url: { url: string; method: 'post' };
}) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    const submit = () =>
        router.post(
            url.url,
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => {
                    setProcessing(false);
                    setOpen(false);
                },
            },
        );

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="secondary">{t('Back')}</Button>
                    </DialogClose>
                    <Button onClick={submit} disabled={processing}>
                        {processing && <Spinner />}
                        {confirmLabel}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function CancelDialog({ booking }: { booking: BookingDetail }) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);
    const { data, setData, submit, processing, errors, reset } = useForm({
        reason: '',
        refund_amount: '0',
    });

    const onSubmit = (e: FormEvent) => {
        e.preventDefault();
        submit(BookingStatusController.cancel(booking.id), {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" className="text-destructive">
                    <Ban /> {t('Cancel booking')}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <form onSubmit={onSubmit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {t('Cancel :no?', { no: booking.booking_no })}
                        </DialogTitle>
                        <DialogDescription>
                            {t(
                                'The hall slot is released at once and can be booked by someone else.',
                            )}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <Label htmlFor="reason">{t('Reason')}</Label>
                        <Textarea
                            id="reason"
                            value={data.reason}
                            onChange={(e) => setData('reason', e.target.value)}
                            required
                            rows={3}
                        />
                        <InputError message={errors.reason} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="refund_amount">
                            {t('Refund amount (৳)')}
                        </Label>
                        <Input
                            id="refund_amount"
                            type="number"
                            min={0}
                            max={booking.paid}
                            value={data.refund_amount}
                            onChange={(e) =>
                                setData('refund_amount', e.target.value)
                            }
                            disabled={booking.paid === 0}
                        />
                        <p className="text-xs text-muted-foreground">
                            {t(
                                'Paid so far: :amount. Refunds are paid out by hand.',
                                {
                                    amount: formatTaka(booking.paid),
                                },
                            )}
                        </p>
                        <InputError message={errors.refund_amount} />
                    </div>

                    <InputError
                        message={
                            (errors as Partial<Record<string, string>>).status
                        }
                    />

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button type="button" variant="secondary">
                                {t('Back')}
                            </Button>
                        </DialogClose>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            {t('Cancel booking')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

/** Confirm / complete / cancel buttons for the booking detail page. */
export function BookingStatusActions({
    booking,
    can,
    hasPayments,
}: {
    booking: BookingDetail;
    can: BookingActions;
    hasPayments: boolean;
}) {
    const { t } = useTranslation();

    const confirmButton = (
        <Button disabled={!hasPayments}>
            <BadgeCheck /> {t('Confirm')}
        </Button>
    );

    return (
        <>
            {can.confirm &&
                (hasPayments ? (
                    <ConfirmStep
                        trigger={confirmButton}
                        title={t('Confirm :no?', { no: booking.booking_no })}
                        description={t(
                            'The date stops being a temporary hold and will not expire.',
                        )}
                        confirmLabel={t('Confirm')}
                        url={BookingStatusController.confirm(booking.id)}
                    />
                ) : (
                    <Tooltip>
                        <TooltipTrigger asChild>
                            <span tabIndex={0}>{confirmButton}</span>
                        </TooltipTrigger>
                        <TooltipContent>
                            {t('Record an advance payment before confirming.')}
                        </TooltipContent>
                    </Tooltip>
                ))}
            {can.complete && (
                <ConfirmStep
                    trigger={
                        <Button>
                            <CalendarCheck2 /> {t('Mark completed')}
                        </Button>
                    }
                    title={t('Mark :no as completed?', {
                        no: booking.booking_no,
                    })}
                    description={t('Use this once the event has taken place.')}
                    confirmLabel={t('Mark completed')}
                    url={BookingStatusController.complete(booking.id)}
                />
            )}
            {can.cancel && <CancelDialog booking={booking} />}
        </>
    );
}
