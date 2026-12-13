<?php

namespace App\Http\Resources\Internal;

use App\Domain\Campaign\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Data campaign untuk daftar, detail, dan form (FR-CMP-01). Membutuhkan relasi `pic`.
 *
 * @mixin Campaign
 */
class CampaignResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'ulid' => $this->ulid,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'objective' => $this->objective,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'pic' => $this->pic ? ['id' => $this->pic->id, 'name' => $this->pic->name] : null,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'badge' => $this->status->badge(),
            ],
            'next_statuses' => array_map(
                fn ($status) => ['value' => $status->value, 'label' => $status->label()],
                $this->status->nextStatuses(),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
