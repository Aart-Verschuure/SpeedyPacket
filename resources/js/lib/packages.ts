// Gedeelde types en teksten voor de pakketpagina's.

export type TimeSlot = 'morning' | 'afternoon' | 'evening';

export const timeSlotLabels: Record<TimeSlot, string> = {
    morning: 'Ochtend (08:00 – 12:00)',
    afternoon: 'Middag (12:00 – 17:00)',
    evening: 'Avond (17:00 – 21:00)',
};

export const deliveredToLabels: Record<string, string> = {
    receiver: 'Ontvanger',
    neighbor: 'Buren',
    returned: 'Retour afzender',
    broken: 'Beschadigd',
    package_pickup: 'Ophaalpunt',
};

export type StatusLog = {
    id: number;
    status: string;
    phase: string;
    date: string | null;
};

export type PackageSummary = {
    id: number;
    tracking_code: string;
    status: string;
    status_color: string;
    receiver_name: string;
    address: string;
    postal_code: string;
    city: string;
    desired_delivery_date: string;
    time_slot: TimeSlot;
    created_at: string | null;
    is_delivered: boolean;
    needs_registration?: boolean;
};

export type DeliveryData = {
    receiver_name: string;
    delivery_street: string;
    delivery_house_number: string;
    delivery_postal_code: string;
    delivery_city: string;
    desired_delivery_date: string;
    time_slot: TimeSlot;
};

export type PriceRate = {
    max_weight_kg: string;
    max_size_cm: number;
    price: string;
};

/**
 * Zoekt het goedkoopste tarief waar het pakket in past. Dit is dezelfde
 * regel als op de server (price_rate::forPackage); de server bepaalt de
 * uiteindelijke prijs.
 */
export function findRate(
    rates: PriceRate[],
    weight: number,
    length: number,
    width: number,
    height: number,
): PriceRate | null {
    if (!weight || !length || !width || !height) {
        return null;
    }

    const longestSide = Math.max(length, width, height);

    return (
        rates
            .filter(
                (r) =>
                    Number(r.max_weight_kg) >= weight &&
                    r.max_size_cm >= longestSide,
            )
            .sort((a, b) => Number(a.price) - Number(b.price))[0] ?? null
    );
}

export function formatPrice(price: string | number): string {
    return Number(price).toLocaleString('nl-NL', {
        style: 'currency',
        currency: 'EUR',
    });
}

/** De datum van morgen in het formaat jjjj-mm-dd (voor een datumveld). */
export function tomorrow(): string {
    const date = new Date();
    date.setDate(date.getDate() + 1);

    return date.toISOString().slice(0, 10);
}

export type Deviation = {
    id: number;
    type: string;
    date: string | null;
    notes?: string | null;
    by?: string;
};

export type RetourInfo = {
    requested_at: string;
    cost?: string;
    is_paid: boolean;
    stage: string;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    total: number;
};
