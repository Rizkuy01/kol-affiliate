<?php

namespace App\Domain\MasterData\Models;

use App\Domain\Shared\Enums\DocumentCategory;

/**
 * Jenis pembayaran (SRS §4.9 `payment_types`). Dokumen wajib per jenis dapat
 * diatur Superadmin karena daftar finalnya masih menunggu Finance (OI-16).
 *
 * @property list<string>|null $required_document_categories
 */
class PaymentType extends MasterDataModel
{
    protected $table = 'payment_types';

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'code', 'required_document_categories', 'is_active'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'required_document_categories' => 'array',
        ];
    }

    /**
     * @return list<DocumentCategory>
     */
    public function requiredDocuments(): array
    {
        return array_values(array_filter(array_map(
            fn (string $value) => DocumentCategory::tryFrom($value),
            $this->required_document_categories ?? [],
        )));
    }
}
