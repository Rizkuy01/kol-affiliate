import { type BadgeVariant } from '@/types/talent';

export type DeliverableStatusValue =
    | 'not_started'
    | 'in_progress'
    | 'in_review'
    | 'revision_required'
    | 'approved'
    | 'scheduled'
    | 'published'
    | 'cancelled';

export interface DeliverableStatus {
    value: DeliverableStatusValue;
    label: string;
    badge: BadgeVariant;
}

export type DeadlineFlag = 'overdue' | 'due_soon' | null;

export interface DeliverableSummary {
    ulid: string;
    title: string;
    status: DeliverableStatus;
    platform: string | null;
    format: string | null;
    deadline: string;
    deadline_flag: DeadlineFlag;
    /** Selisih hari ke deadline (negatif = lewat); null untuk konten final. */
    days_to_deadline: number | null;
    draft_url: string | null;
    content_url: string | null;
    published_at: string | null;
    published_on_time: boolean | null;
    is_verified: boolean;
    pending_submission: 'draft' | 'final' | null;
    last_status_changed_at: string;
    collaboration: {
        ulid: string;
        reference_no: string;
        talent: string;
        talent_ulid: string;
        pic: string | null;
        campaign: string | null;
    };
}

/** Baris di daftar konten: ditambah status tujuan yang sah untuk ubah status massal. */
export interface DeliverableListItem extends DeliverableSummary {
    next_statuses: DeliverableStatusValue[];
}

export interface DeliverableDetail extends DeliverableSummary {
    platform_id: number;
    content_format_id: number;
    brief: string | null;
    verified_at: string | null;
    verified_by: string | null;
    created_by: string | null;
    created_at: string | null;
}

export interface DeliverableFormOptions {
    platforms: { value: number; label: string }[];
    formats: { value: number; label: string }[];
    maxQuantity: number;
}

export interface DeliverableCounts {
    total: number;
    active: number;
    not_started: number;
    in_progress: number;
    in_review: number;
    revision_required: number;
    approved: number;
    published: number;
    overdue: number;
    due_soon: number;
}
