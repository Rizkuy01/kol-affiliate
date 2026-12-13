<?php

namespace App\Http\Requests\Internal;

use App\Domain\Talent\Enums\TalentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi form talent (FR-TAL-02). Otorisasi lewat TalentPolicy di controller.
 */
class TalentRequest extends FormRequest
{
    public const PHONE_RULE = 'regex:/^\+?[0-9\s().-]{8,20}$/';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_kol' => $this->boolean('is_kol'),
            'is_affiliate' => $this->boolean('is_affiliate'),
            'email' => filled($this->input('email')) ? trim((string) $this->input('email')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', self::PHONE_RULE],
            'is_kol' => ['boolean'],
            'is_affiliate' => ['boolean'],
            'status' => ['required', Rule::enum(TalentStatus::class)],
            'internal_notes' => ['nullable', 'string', 'max:5000'],

            'niche_ids' => ['array', 'max:20'],
            'niche_ids.*' => ['integer', 'distinct', Rule::exists('niches', 'id')],

            'social_accounts' => ['array', 'max:20'],
            'social_accounts.*.id' => ['nullable', 'integer'],
            'social_accounts.*.platform_id' => ['required', 'integer', Rule::exists('platforms', 'id')],
            'social_accounts.*.username' => ['required', 'string', 'max:100', 'regex:/^@?[A-Za-z0-9._-]+$/'],
            'social_accounts.*.url' => ['nullable', 'url:http,https', 'max:255'],
            'social_accounts.*.followers' => ['nullable', 'integer', 'min:0', 'max:9999999999'],

            'addresses' => ['array', 'max:10'],
            'addresses.*.id' => ['nullable', 'integer'],
            'addresses.*.label' => ['required', 'string', 'max:50'],
            'addresses.*.recipient_name' => ['required', 'string', 'max:150'],
            'addresses.*.phone' => ['required', 'string', self::PHONE_RULE],
            'addresses.*.address_line' => ['required', 'string', 'max:500'],
            'addresses.*.city' => ['required', 'string', 'max:100'],
            'addresses.*.province' => ['required', 'string', 'max:100'],
            'addresses.*.postal_code' => ['nullable', 'digits:5'],
            'addresses.*.is_primary' => ['boolean'],

            // FR-TAL-04: setelah peringatan data ganda, Admin dapat tetap menyimpan.
            'confirm_duplicate' => ['boolean'],
        ];
    }

    /**
     * @return list<\Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->boolean('is_kol') && ! $this->boolean('is_affiliate')) {
                    $validator->errors()->add('type', 'Pilih minimal satu tipe: KOL atau Affiliate.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'phone' => 'nomor telepon',
            'internal_notes' => 'catatan internal',
            'niche_ids.*' => 'niche',
            'social_accounts.*.platform_id' => 'platform',
            'social_accounts.*.username' => 'username',
            'social_accounts.*.url' => 'URL profil',
            'social_accounts.*.followers' => 'followers',
            'addresses.*.label' => 'label alamat',
            'addresses.*.recipient_name' => 'nama penerima',
            'addresses.*.phone' => 'telepon penerima',
            'addresses.*.address_line' => 'alamat',
            'addresses.*.city' => 'kota/kabupaten',
            'addresses.*.province' => 'provinsi',
            'addresses.*.postal_code' => 'kode pos',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Format nomor telepon tidak valid. Contoh: 0812-3456-7890.',
            'addresses.*.phone.regex' => 'Format telepon penerima tidak valid. Contoh: 0812-3456-7890.',
            'social_accounts.*.username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
        ];
    }
}
