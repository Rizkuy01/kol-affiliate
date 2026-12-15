<?php

namespace App\Http\Requests\Internal;

use App\Domain\Campaign\Models\Campaign;
use App\Domain\Collaboration\Enums\CollaborationType;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Shared\Rules\ActiveInternalUser;
use App\Domain\Talent\Models\Talent;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi form collaboration (FR-COL-01). Otorisasi lewat CollaborationPolicy di controller.
 */
class CollaborationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'campaign_id' => filled($this->input('campaign_id')) ? $this->input('campaign_id') : null,
            'agreement_date' => filled($this->input('agreement_date')) ? $this->input('agreement_date') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $collaboration = $this->route('collaboration');
        $current = $collaboration instanceof Collaboration ? $collaboration : null;

        return [
            // Talent yang sudah dihapus atau dianonimkan tidak dapat dipilih untuk collaboration baru.
            'talent_id' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail) use ($current) {
                if ($current && (int) $value === $current->talent_id) {
                    return;
                }

                $talent = Talent::query()->find($value);

                if (! $talent) {
                    $fail('Talent tidak ditemukan.');
                } elseif ($talent->isAnonymized()) {
                    $fail('Talent ini sudah dianonimkan dan tidak dapat dipilih.');
                }
            }],
            // Campaign yang sudah selesai/dibatalkan tidak menerima collaboration baru.
            'campaign_id' => ['nullable', 'integer', function (string $attribute, mixed $value, Closure $fail) use ($current) {
                if ($current && (int) $value === $current->campaign_id) {
                    return;
                }

                $campaign = Campaign::query()->find($value);

                if (! $campaign) {
                    $fail('Campaign tidak ditemukan.');
                } elseif (! $campaign->acceptsCollaborations()) {
                    $fail("Campaign {$campaign->code} sudah {$campaign->status->label()} dan tidak dapat dipilih.");
                }
            }],
            'type' => ['required', Rule::enum(CollaborationType::class)],
            'agreement_date' => ['nullable', 'date'],
            'pic_user_id' => ['required', 'integer', new ActiveInternalUser($current?->pic_user_id)],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
            'notes_for_talent' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'talent_id' => 'talent',
            'campaign_id' => 'campaign',
            'type' => 'jenis kerja sama',
            'agreement_date' => 'tanggal kesepakatan',
            'pic_user_id' => 'PIC',
            'internal_notes' => 'catatan internal',
            'notes_for_talent' => 'catatan untuk talent',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'talent_id.required' => 'Pilih talent terlebih dahulu.',
        ];
    }
}
