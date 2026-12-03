export type AddonPriceType = 'fixed' | 'per_guest';

export type HallPhoto = {
    path: string;
    url: string;
};

export type Hall = {
    id: number;
    name: string;
    slug: string;
    capacity: number;
    base_rent: number;
    description: string | null;
    is_active: boolean;
    photos: HallPhoto[];
};

export type Package = {
    id: number;
    name: string;
    description: string | null;
    included_items: string[] | null;
    price_per_guest: number;
    min_guests: number;
    is_active: boolean;
};

export type Addon = {
    id: number;
    name: string;
    price_type: AddonPriceType;
    price: number;
    is_active: boolean;
};

export type VenueSettings = {
    venue_name: string;
    venue_name_bn: string | null;
    logo_path: string | null;
    logo_url: string | null;
    address: string;
    phone: string;
    vat_percent: number;
    lunch_start: string;
    lunch_end: string;
    dinner_start: string;
    dinner_end: string;
    tentative_hold_days: number;
    receipt_footer: string | null;
    agreement_terms: string | null;
};

export type BookingStatus =
    | 'tentative'
    | 'confirmed'
    | 'completed'
    | 'cancelled';

export type ShiftOption = 'lunch' | 'dinner' | 'full_day';

export type EventType =
    | 'wedding'
    | 'gaye_holud'
    | 'reception'
    | 'akika'
    | 'birthday'
    | 'corporate'
    | 'other';

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: { url: string | null; label: string; active: boolean }[];
};

export type BookingRow = {
    id: number;
    booking_no: string;
    event_date: string;
    shift: ShiftOption;
    event_type: EventType;
    guest_count: number;
    status: BookingStatus;
    hall: string;
    customer: { name: string; phone: string };
    total: number;
    due: number;
    can_edit: boolean;
};

export type CustomerInput = {
    phone: string;
    name: string;
    alt_phone: string | null;
    address: string | null;
    nid: string | null;
};

export type Customer = CustomerInput & {
    id: number;
    notes: string | null;
};

export type ShiftChoice = { value: ShiftOption; time: string };

export type EventTypeChoice = { value: EventType; label: string };

export type HallChoice = Pick<Hall, 'id' | 'name' | 'capacity' | 'base_rent'>;

export type PackageChoice = Pick<
    Package,
    'id' | 'name' | 'price_per_guest' | 'min_guests'
>;

export type AddonChoice = Pick<Addon, 'id' | 'name' | 'price_type' | 'price'>;

export type PriceBreakdown = {
    hall: {
        name: string;
        rent_per_shift: number;
        shifts: number;
        amount: number;
    };
    package: {
        name: string;
        price_per_guest: number;
        guests: number;
        amount: number;
    } | null;
    addons: {
        addon_id: number;
        name: string;
        price_type: AddonPriceType;
        unit_price: number;
        quantity: number;
        amount: number;
    }[];
    subtotal: number;
    vat_percent: number;
    vat_amount: number;
    discount: number;
    total: number;
};

export type PaymentMethod = 'cash' | 'bkash' | 'nagad' | 'bank' | 'cheque';

export type BookingDetail = {
    id: number;
    booking_no: string;
    status: BookingStatus;
    event_date: string;
    shift: ShiftOption;
    event_type: EventType;
    guest_count: number;
    hall: string;
    package: string | null;
    notes: string | null;
    customer: Pick<Customer, 'id' | 'name' | 'phone' | 'alt_phone' | 'address'>;
    breakdown: PriceBreakdown | null;
    total: number;
    paid: number;
    due: number;
    tentative_expires_at: string | null;
    cancel_reason: string | null;
    refund_amount: number | null;
    created_by: string | null;
};

export type BookingPayment = {
    id: number;
    receipt_no: string;
    amount: number;
    method: PaymentMethod;
    transaction_ref: string | null;
    paid_on: string;
    received_by: string | null;
    note: string | null;
    can_edit: boolean;
    can_delete: boolean;
};

export type BookingInstallment = {
    id: number;
    due_date: string;
    amount: number;
    note: string | null;
    overdue: boolean;
};

export type PaymentRow = {
    id: number;
    receipt_no: string;
    paid_on: string;
    amount: number;
    method: PaymentMethod;
    transaction_ref: string | null;
    booking: { id: number; booking_no: string };
    customer: string;
    received_by: string | null;
};

export type TimelineEvent = {
    type: 'created' | 'payment' | 'confirmed' | 'completed' | 'cancelled';
    at: string;
    by: string | null;
    amount?: number;
    detail?: string | null;
};

export type BookingActions = {
    edit: boolean;
    confirm: boolean;
    complete: boolean;
    cancel: boolean;
    delete: boolean;
    add_payment: boolean;
    plan_installments: boolean;
};

export type CalendarBooking = {
    id: number;
    booking_no: string;
    date: string;
    shift: ShiftOption;
    status: BookingStatus;
    event_type: EventType;
    hall: string;
    customer: string;
    guest_count: number;
};

export type PublicVenue = {
    name: string;
    name_bn: string | null;
    address: string;
    phone: string;
    logo_url: string | null;
};

export type PublicHall = {
    id: number;
    name: string;
    slug: string;
    capacity: number;
    base_rent: number;
    description: string | null;
    photos: string[];
};

export type PublicPackage = {
    id: number;
    name: string;
    description: string | null;
    included_items: string[];
    price_per_guest: number;
    min_guests: number;
};

export type HallAvailability = {
    id: number;
    name: string;
    slug: string;
    capacity: number;
    lunch: boolean;
    dinner: boolean;
    fits: boolean;
};

export type EnquiryStatus = 'new' | 'converted' | 'closed';

export type EnquiryRow = {
    id: number;
    name: string;
    phone: string;
    event_date: string;
    shift: ShiftOption;
    event_type: EventType;
    guest_count: number;
    message: string | null;
    status: EnquiryStatus;
    hall: { id: number; name: string } | null;
    booking: { id: number; booking_no: string } | null;
    received_at: string | null;
    past: boolean;
    slot_free: boolean | null;
};

export type DashboardEvent = {
    id: number;
    booking_no: string;
    event_date: string;
    shift: ShiftOption;
    event_type: EventType;
    guest_count: number;
    status: BookingStatus;
    hall: string;
    customer: { name: string; phone: string };
};

export type DashboardOperations = {
    today: DashboardEvent[];
    upcoming: DashboardEvent[];
    expiring: (DashboardEvent & { expires_at: string | null })[];
    overdue: (DashboardEvent & { due: number; overdue_since: string })[];
    enquiries: {
        id: number;
        name: string;
        phone: string;
        event_date: string;
        shift: ShiftOption;
        hall: string | null;
        guest_count: number;
    }[];
    counts: {
        today: number;
        upcoming: number;
        expiring: number;
        overdue: number;
        enquiries: number;
    };
};

/** Admin only: never present in a manager's props. */
export type DashboardRevenue = {
    month_revenue: number;
    previous_month_revenue: number;
    shifts: { booked: number; free: number };
    chart: { month: string; revenue: number }[];
};

export type ReportType =
    | 'bookings'
    | 'revenue-month'
    | 'revenue-hall'
    | 'dues'
    | 'occupancy';

export type ReportColumn = {
    key: string;
    label: string;
    type: 'text' | 'date' | 'number' | 'money' | 'percent';
};

export type ReportCell = string | number | null;

export type Report = {
    type: ReportType;
    title: string;
    columns: ReportColumn[];
    rows: Record<string, ReportCell>[];
    totals: Record<string, ReportCell> | null;
};

export type SmsType =
    | 'booking_confirmed'
    | 'payment_received'
    | 'due_reminder'
    | 'tentative_expiring';

export type SmsLogRow = {
    id: number;
    phone: string;
    type: SmsType;
    locale: string;
    message: string;
    driver: string;
    booking: { id: number; booking_no: string } | null;
    sent_at: string | null;
};

export type ActivityRow = {
    id: number;
    action: string;
    description: string;
    user: string | null;
    subject: string | null;
    booking_id: number | null;
    properties: Record<string, unknown> | null;
    at: string | null;
};

export type StaffRole = 'admin' | 'manager';

export type StaffUser = {
    id: number;
    name: string;
    email: string;
    role: StaffRole;
    is_active: boolean;
};
