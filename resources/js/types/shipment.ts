import { type BadgeVariant } from '@/types/talent';

export type ShipmentStatusValue = 'packing' | 'ready' | 'in_transit' | 'delivered' | 'failed' | 'returned' | 'cancelled';

export interface ShipmentStatus {
    value: ShipmentStatusValue;
    label: string;
    badge: BadgeVariant;
}

/** Tautan lacak resmi ekspedisi; `direct` = langsung menampilkan hasil untuk resi ini. */
export interface ShipmentTracking {
    url: string;
    direct: boolean;
}

/** ShipmentPresenter::summary() */
export interface ShipmentSummary {
    ulid: string;
    reference_no: string;
    status: ShipmentStatus;
    is_stuck: boolean;
    awaiting_confirmation: boolean;
    stuck_days: number | null;
    courier: string | null;
    awb_number: string | null;
    tracking: ShipmentTracking | null;
    recipient_name: string;
    shipped_at: string | null;
    estimated_arrival: string | null;
    received_at: string | null;
    last_status_changed_at: string;
    total_quantity: number;
    items: { name: string; quantity: number }[];
    collaboration: { ulid: string; reference_no: string; talent: string; pic: string | null };
}

/** Baris di daftar pengiriman: ditambah status tujuan yang sah untuk ubah status massal. */
export interface ShipmentListItem extends ShipmentSummary {
    next_statuses: ShipmentStatusValue[];
}

export interface ShipmentDetail extends Omit<ShipmentSummary, 'items' | 'collaboration'> {
    courier_id: number;
    talent_address_id: number | null;
    recipient_phone: string;
    address_text: string;
    created_by: string | null;
    created_at: string | null;
    items: {
        allocation: string;
        product_ulid: string;
        name: string;
        sku: string;
        cover_url: string | null;
        quantity: number;
        allocated: number;
    }[];
    collaboration: ShipmentSummary['collaboration'] & {
        status: { label: string; badge: BadgeVariant };
        talent_ulid: string;
    };
}

/** ShipmentPresenter::formOptions() */
export interface ShipmentFormOptions {
    couriers: { value: number; label: string }[];
    addresses: { id: number; label: string; is_primary: boolean; recipient_name: string; phone: string; text: string }[];
    allocations: { ulid: string; name: string; sku: string; cover_url: string | null; quantity: number; available: number }[];
    initialStatuses: { value: ShipmentStatusValue; label: string }[];
}
