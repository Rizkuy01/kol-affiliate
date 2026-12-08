<?php

namespace App\Http\Resources\Internal;

use App\Domain\Collaboration\Enums\CollaborationStatus;
use App\Domain\Collaboration\Models\Collaboration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Data collaboration untuk daftar, detail, dan form (FR-COL-01/04).
 * Membutuhkan relasi `talent`, `campaign`, dan `pic`.
 *
 * @mixin Collaboration
 */
class CollaborationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'ulid' => $this->ulid,
            'reference_no' => $this->reference_no,
            'talent' => [
                'id' => $this->talent->id,
                'ulid' => $this->talent->ulid,
                'name' => $this->talent->name,
                'type_label' => $this->talent->type()?->label(),
                'is_deleted' => $this->talent->trashed(),
            ],
            'campaign' => $this->campaign ? [
                'id' => $this->campaign->id,
                'ulid' => $this->campaign->ulid,
                'code' => $this->campaign->code,
                'name' => $this->campaign->name,
                'is_deleted' => $this->campaign->trashed(),
            ] : null,
            'type' => ['value' => $this->type->value, 'label' => $this->type->label()],
            'agreement_date' => $this->agreement_date?->toDateString(),
            'pic' => $this->pic ? ['id' => $this->pic->id, 'name' => $this->pic->name] : null,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'badge' => $this->status->badge(),
            ],
            'status_before_hold' => $this->status_before_hold?->label(),
            'next_statuses' => array_map(
                fn (CollaborationStatus $status) => ['value' => $status->value, 'label' => $status->label()],
                $this->resource->nextStatuses(),
            ),
            'internal_notes' => $this->internal_notes,
            'notes_for_talent' => $this->notes_for_talent,
            'completion_exception_note' => $this->completion_exception_note,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
