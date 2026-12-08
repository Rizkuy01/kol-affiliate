<?php

namespace App\Http\Resources\Internal;

use App\Domain\Shared\Enums\DocumentCategory;
use App\Domain\Shared\Models\Attachment;
use App\Domain\Talent\Models\Talent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Data Sensitif talent (FR-TAL-03). Hanya dikirim jika pengguna memiliki
 * `talents.view_sensitive`; controller yang memeriksa, bukan frontend.
 *
 * @mixin Talent
 */
class TalentSensitiveResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $document = fn (DocumentCategory $category) => ($file = $this->identityDocument($category)) ? $this->document($file) : null;

        return [
            'npwp' => $this->npwp,
            'bank_name' => $this->bank_name,
            'bank_account_number' => $this->bank_account_number,
            'bank_account_holder' => $this->bank_account_holder,
            'documents' => [
                'ktp' => $document(DocumentCategory::Ktp),
                'npwp' => $document(DocumentCategory::Npwp),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function document(Attachment $file): array
    {
        return [
            'ulid' => $file->ulid,
            'original_name' => $file->original_name,
            'mime_type' => $file->mime_type,
            'size_bytes' => $file->size_bytes,
            'uploaded_at' => $file->created_at->toIso8601String(),
            'url' => route('internal.talent.dokumen', [$this->ulid, $file->ulid]),
        ];
    }
}
