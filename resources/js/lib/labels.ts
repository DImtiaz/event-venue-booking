import type {
    BookingStatus,
    EventType,
    PaymentMethod,
    ShiftOption,
} from '@/types';

/** English labels; pass through t() for Bangla. */
export const SHIFT_LABELS: Record<ShiftOption, string> = {
    lunch: 'Lunch',
    dinner: 'Dinner',
    full_day: 'Full day',
};

export const EVENT_TYPE_LABELS: Record<EventType, string> = {
    wedding: 'Wedding',
    gaye_holud: 'Gaye Holud',
    reception: 'Reception (Bou Bhat)',
    akika: 'Akika',
    birthday: 'Birthday',
    corporate: 'Corporate',
    other: 'Other',
};

export const STATUS_LABELS: Record<BookingStatus, string> = {
    tentative: 'Tentative',
    confirmed: 'Confirmed',
    completed: 'Completed',
    cancelled: 'Cancelled',
};

/** 2026-12-25 → 25 Dec 2026, read as a calendar date (no timezone shift). */
export function formatDate(iso: string, locale: string = 'en'): string {
    const [y, m, d] = iso.split('-').map(Number);

    return new Intl.DateTimeFormat(locale === 'bn' ? 'bn-BD' : 'en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(y, m - 1, d));
}

export const PAYMENT_METHOD_LABELS: Record<PaymentMethod, string> = {
    cash: 'Cash',
    bkash: 'bKash',
    nagad: 'Nagad',
    bank: 'Bank transfer',
    cheque: 'Cheque',
};

/** ISO timestamp → 3 Dec 2026, 4:05 pm in Dhaka time. */
export function formatDateTime(iso: string, locale: string = 'en'): string {
    return new Intl.DateTimeFormat(locale === 'bn' ? 'bn-BD' : 'en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        timeZone: 'Asia/Dhaka',
    }).format(new Date(iso));
}

/** Today's date in Dhaka as YYYY-MM-DD. */
export function todayInDhaka(): string {
    return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dhaka' }).format(
        new Date(),
    );
}
