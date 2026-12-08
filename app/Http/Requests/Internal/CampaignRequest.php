<?php

namespace App\Http\Requests\Internal;

use App\Domain\Campaign\Models\Campaign;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi form campaign (FR-CMP-01). Otorisasi lewat CampaignPolicy di controller.
 */
class CampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'objective' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'pic_user_id' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail) {
                // PIC lama boleh dipertahankan walau akunnya sudah dinonaktifkan.
                $campaign = $this->route('campaign');
                $unchanged = $campaign instanceof Campaign && (int) $campaign->pic_user_id === (int) $value;

                $valid = $unchanged || User::query()->internal()->where('is_active', true)->whereKey($value)->exists();

                if (! $valid) {
                    $fail('PIC harus pengguna internal yang aktif.');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama campaign',
            'description' => 'deskripsi',
            'objective' => 'tujuan',
            'start_date' => 'tanggal mulai',
            'end_date' => 'tanggal selesai',
            'pic_user_id' => 'PIC',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }
}
