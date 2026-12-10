<?php

namespace App\Domain\Product\Policies;

use App\Domain\Product\Models\Product;
use App\Models\User;

/**
 * Akses master produk (SRS Lampiran A): semua role internal melihat, Admin mengelola.
 */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('products.view');
    }

    public function view(User $user, Product $product): bool
    {
        return $user->can('products.view');
    }

    public function create(User $user): bool
    {
        return $user->can('products.manage');
    }

    public function update(User $user, Product $product): bool
    {
        return $user->can('products.manage');
    }

    /** Produk yang sudah pernah dialokasikan hanya dapat dinonaktifkan (FR-PRD-01). */
    public function delete(User $user, Product $product): bool
    {
        return $user->can('products.manage') && ! $product->allocations()->exists();
    }
}
