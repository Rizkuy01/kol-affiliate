import { type BadgeVariant } from '@/types/talent';

export type PaymentRequestStatusValue = 'unpaid' | 'partially_paid' | 'paid' | 'cancelled';
export type PaymentTermStatusValue = 'unpaid' | 'paid';

export interface PaymentStatus<T extends string = PaymentRequestStatusValue> {
    value: T;
    label: string;
    badge: BadgeVariant;
}

export interface PaymentFile {
    ulid: string;
    category: { value: string; label: string };
    original_name: string;
    mime_type: string;
    size_bytes: number;
    uploaded_by: string | null;
    created_at: string | null;
    url: string;
}

export interface PaymentRequestSummary {
    ulid: string;
    reference_no: string;
    status: PaymentStatus;
    type: string | null;
    reason: string;
    recipient_name: string;
    total_amount: number;
    paid_amount: number;
    outstanding_amount: number;
    terms_paid: number;
    terms_total: number;
    /** Termin belum dibayar berikutnya; null bila lunas atau dibatalkan. */
    next_term: { name: string; amount: number; due_date: string | null; is_overdue: boolean } | null;
    is_editable: boolean;
    created_by: string | null;
    created_at: string | null;
    collaboration: {
        ulid: string;
        reference_no: string;
        talent: string;
        talent_ulid: string;
        pic: string | null;
        campaign: string | null;
    };
}

export interface PaymentTerm {
    ulid: string;
    sequence: number;
    name: string;
    amount: number;
    due_date: string | null;
    status: PaymentStatus<PaymentTermStatusValue>;
    is_overdue: boolean;
    /** Selisih hari ke jatuh tempo (negatif = lewat); null bila dibayar/tanpa jatuh tempo. */
    days_to_due: number | null;
    paid_at: string | null;
    payment_reference: string | null;
    marked_paid_by: string | null;
    marked_paid_at: string | null;
    proofs: PaymentFile[];
}

/** Rekening penuh hanya untuk Admin dan Finance; role lain melihat nomor tersamar. */
export interface PaymentBank {
    name: string | null;
    account_number: string | null;
    account_holder: string | null;
    masked: boolean;
}

export interface PaymentRequestDetail extends PaymentRequestSummary {
    payment_type_id: number;
    bank: PaymentBank;
    cancelled_reason: string | null;
    cancelled_at: string | null;
    cancelled_by: string | null;
    terms: PaymentTerm[];
    documents: PaymentFile[];
}

/** Baris daftar termin (Termin belum dibayar, Riwayat pembayaran). */
export interface PaymentTermRow extends PaymentTerm {
    request: {
        ulid: string;
        reference_no: string;
        type: string | null;
        recipient_name: string;
        status: PaymentStatus;
        collaboration: { ulid: string; reference_no: string; talent: string; campaign: string | null };
    };
}

export interface PaymentRequiredDocument {
    value: string;
    label: string;
    /** KTP/NPWP diambil dari Data Sensitif talent, tidak diunggah di pengajuan. */
    from_talent: boolean;
    available: boolean;
}

export interface PaymentFormOptions {
    paymentTypes: { value: number; label: string; required_documents: PaymentRequiredDocument[] }[];
    documentCategories: { value: string; label: string }[];
    maxTerms: number;
    canEditBank: boolean;
    talentHasBank: boolean;
    defaults: {
        recipient_name: string;
        bank_name: string | null;
        bank_account_number: string | null;
        bank_account_holder: string | null;
        masked_account_number: string | null;
    };
}
