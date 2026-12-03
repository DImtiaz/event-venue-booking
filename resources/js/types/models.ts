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
