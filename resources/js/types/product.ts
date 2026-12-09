/** Baris master produk (ProductController@index). */
export interface ProductRow {
    ulid: string;
    sku: string;
    name: string;
    category: string | null;
    reference_value: number;
    is_active: boolean;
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
    product: { sku: string; name: string; category: string | null; is_active: boolean };
    quantity: number;
    unit_value: number;
    total_value: number;
    shipped_quantity: number;
    notes: string | null;
}
