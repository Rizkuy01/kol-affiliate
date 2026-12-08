import { type BadgeVariant } from '@/types/talent';

export type CollaborationStatusValue = 'draft' | 'agreed' | 'in_progress' | 'on_hold' | 'completed' | 'cancelled';

/** App\Http\Resources\Internal\CollaborationResource */
export interface Collaboration {
    ulid: string;
    reference_no: string;
    talent: { id: number; ulid: string; name: string; type_label: string | null; is_deleted: boolean };
    campaign: { id: number; ulid: string; code: string; name: string; is_deleted: boolean } | null;
    type: { value: 'kol' | 'affiliate'; label: string };
    agreement_date: string | null;
    pic: { id: number; name: string } | null;
    status: { value: CollaborationStatusValue; label: string; badge: BadgeVariant };
    status_before_hold: string | null;
    next_statuses: { value: CollaborationStatusValue; label: string }[];
    internal_notes: string | null;
    notes_for_talent: string | null;
    completion_exception_note: string | null;
    created_at: string | null;
}

/** Hasil pencarian talent (TalentController@lookup / @quickStore). */
export interface TalentOption {
    id: number;
    name: string;
    type_label: string | null;
    is_kol: boolean;
    is_affiliate: boolean;
    username?: string | null;
    status_label?: string;
}

export interface CollaborationDocument {
    ulid: string;
    category: string;
    original_name: string;
    size_bytes: number;
    uploaded_by: string | null;
    created_at: string | null;
    url: string;
}
