/** Bentuk data talent dari App\Http\Resources\Internal\Talent*Resource. */

export type BadgeVariant = 'primary' | 'secondary' | 'neutral' | 'success' | 'warning' | 'error';

export interface StatusValue {
    value: string;
    label: string;
    badge: BadgeVariant;
}

export interface TalentListItem {
    ulid: string;
    name: string;
    username: string | null;
    type_label: string | null;
    platforms: string[];
    niches: string[];
    status: StatusValue;
    phone: string | null;
    email: string | null;
}

export interface TalentSocialAccount {
    id: number;
    platform_id: number;
    platform_name: string | null;
    username: string;
    url: string | null;
    followers: number | null;
}

export interface TalentAddress {
    id: number;
    label: string;
    recipient_name: string;
    phone: string;
    address_line: string;
    city: string;
    province: string;
    postal_code: string | null;
    is_primary: boolean;
}

export interface TalentPortal {
    status: 'not_invited' | 'invited' | 'expired' | 'active' | 'inactive';
    label: string;
    badge: BadgeVariant;
    user: { email: string; is_active: boolean; last_login_at: string | null; privacy_accepted_at: string | null } | null;
    invitation: { email: string; sent_at: string; expires_at: string; sent_by: string | null } | null;
}

export interface TalentDetail {
    ulid: string;
    name: string;
    email: string | null;
    phone: string | null;
    is_kol: boolean;
    is_affiliate: boolean;
    type_label: string | null;
    status: StatusValue;
    internal_notes: string | null;
    niches: { id: number; name: string }[];
    social_accounts: TalentSocialAccount[];
    addresses: TalentAddress[];
    portal: TalentPortal;
    /** FR-PDP-03: terisi bila identitas talent sudah dihapus permanen. */
    anonymized: { at: string; by: string | null } | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface TalentDocument {
    ulid: string;
    original_name: string;
    mime_type: string;
    size_bytes: number;
    uploaded_at: string;
    url: string;
}

export interface TalentSensitive {
    npwp: string | null;
    bank_name: string | null;
    bank_account_number: string | null;
    bank_account_holder: string | null;
    documents: { ktp: TalentDocument | null; npwp: TalentDocument | null };
}
