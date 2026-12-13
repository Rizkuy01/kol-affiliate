<?php

namespace App\Domain\Collaboration\Actions;

use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Shared\Support\ReferenceNumber;
use Illuminate\Support\Facades\DB;

/**
 * Membuat atau mengubah collaboration (FR-COL-01). Collaboration baru berstatus
 * Draft dan mendapat nomor referensi COL-YYYY-NNNNN (FR-COL-03).
 */
class SaveCollaboration
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Collaboration $collaboration, array $data): Collaboration
    {
        return DB::transaction(function () use ($collaboration, $data) {
            $collaboration->fill($data);

            if (! $collaboration->exists) {
                $collaboration->reference_no = ReferenceNumber::next('COL', 5);
            }

            $collaboration->save();

            return $collaboration;
        });
    }
}
