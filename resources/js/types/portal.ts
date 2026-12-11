import { type ShipmentTracking } from '@/types/shipment';
import { type BadgeVariant } from '@/types/talent';

export interface PortalState {
    value: string;
    label: string;
    badge: BadgeVariant;
}

export interface PortalCollaborationRef {
    ulid: string;
    reference_no: string;
    campaign: string | null;
}

export interface PortalCollaboration {
    ulid: string;
    reference_no: string;
    campaign: string | null;
    type: string;
    status: PortalState;
    is_active: boolean;
    agreement_date: string | null;
    counts: {
        products: number;
        shipments_in_transit: number;
        deliverables: number;
        deliverables_published: number;
        deliverables_todo: number;
        payment_total: number;
        payment_paid: number;
    };
    notes_for_talent?: string | null;
}

export interface PortalProduct {
    id: number;
    name: string;
    category: string | null;
    quantity: number;
    unit_value: number;
    total_value: number;
    cover_url: string | null;
}

export interface PortalShipment {
    ulid: string;
    reference_no: string;
    status: PortalState;
    courier: string | null;
    awb_number: string | null;
    tracking: ShipmentTracking | null;
    shipped_at: string | null;
    estimated_arrival: string | null;
    received_at: string | null;
    recipient_name: string;
    address_text: string;
    items: { name: string; quantity: number }[];
    collaboration: PortalCollaborationRef;
    confirmation: PortalReceiptConfirmation | null;
    can_confirm: boolean;
}

export interface PortalReceiptConfirmation {
    status: 'pending' | 'rejected';
    received_at: string;
    confirmed_at: string;
    review_note: string | null;
}

export type PortalDeliverableGroup = 'todo' | 'waiting' | 'done';

export interface PortalDeliverable {
    ulid: string;
    title: string;
    platform: string | null;
    format: string | null;
    brief: string | null;
    deadline: string;
    deadline_flag: 'overdue' | 'due_soon' | null;
    days_to_deadline: number | null;
    status: PortalState;
    group: PortalDeliverableGroup;
    next_step: string;
    draft_url: string | null;
    content_url: string | null;
    published_at: string | null;
    notes: { id: number; body: string; at: string | null }[];
    collaboration: PortalCollaborationRef;
    submission: PortalContentSubmission | null;
    can_submit_draft: boolean;
    can_submit_final: boolean;
}

export interface PortalContentSubmission {
    type: 'draft' | 'final';
    status: 'pending' | 'rejected';
    url: string;
    published_at: string | null;
    submitted_at: string | null;
    review_note: string | null;
}

export interface PortalPayment {
    ulid: string;
    reference_no: string;
    type: string | null;
    reason: string;
    status: PortalState;
    total_amount: number;
    paid_amount: number;
    outstanding_amount: number;
    created_at: string | null;
    terms: { ulid: string; name: string; amount: number; due_date: string | null; status: PortalState; paid_at: string | null }[];
    collaboration: PortalCollaborationRef;
}
