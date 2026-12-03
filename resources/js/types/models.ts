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
