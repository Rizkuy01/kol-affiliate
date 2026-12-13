import { type BadgeVariant } from '@/types/talent';

export type CampaignStatusValue = 'draft' | 'active' | 'completed' | 'cancelled';

/** App\Http\Resources\Internal\CampaignResource */
export interface Campaign {
    ulid: string;
    code: string;
    name: string;
    description: string | null;
    objective: string | null;
    start_date: string;
    end_date: string;
    pic: { id: number; name: string } | null;
    status: { value: CampaignStatusValue; label: string; badge: BadgeVariant };
    next_statuses: { value: CampaignStatusValue; label: string }[];
    created_at: string | null;
}

/** Ringkasan FR-CMP-03; terisi setelah modul Kerja sama, Produk, Konten, dan Pembayaran tersedia. */
export interface CampaignSummary {
    collaborations: number;
    talents: number;
    barter_value: number;
    payment_submitted: number;
    payment_paid: number;
    deliverables_published: number;
    deliverables_total: number;
}
