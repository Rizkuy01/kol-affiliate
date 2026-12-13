/** Baris master produk (ProductController@index). */
export interface ProductRow {
    ulid: string;
    sku: string;
    name: string;
    category: string | null;
    /** Harga per pcs; nilai awal barter saat dialokasikan. */
    reference_value: number;
    is_active: boolean;
    cover_url: string | null;
    image_count: number;
    allocated_quantity: number;
    can_delete: boolean;
}

/** Pilihan produk saat menambah alokasi. */
export interface ProductOption {
    id: number;
    sku: string;
    name: string;
    category: string | null;
    reference_value: number;
}

/** Alokasi produk di tab Produk kerja sama. */
export interface ProductAllocation {
    ulid: string;
    product: { ulid: string; cover_url: string | null; sku: string; name: string; category: string | null; is_active: boolean };
    quantity: number;
    unit_value: number;
    total_value: number;
    shipped_quantity: number;
    notes: string | null;
}

/** Gambar produk; urutan pertama adalah gambar utama. */
export interface ProductImage {
    ulid: string;
    url: string;
    original_name: string;
    size_bytes: number;
    width: number | null;
    height: number | null;
}

/** Data produk untuk halaman detail dan form ubah. */
export interface ProductDetail {
    ulid: string;
    sku: string;
    name: string;
    category: string | null;
    description: string | null;
    composition: string | null;
    reference_value: number;
    is_active: boolean;
    images: ProductImage[];
    created_at?: string | null;
    updated_at?: string | null;
}

export interface ImageRules {
    max_images: number;
    max_size_mb: number;
    accept: string;
}
