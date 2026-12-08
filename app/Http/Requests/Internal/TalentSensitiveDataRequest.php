<?php

namespace App\Http\Requests\Internal;

use App\Domain\Shared\Actions\StoreAttachment;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Data Sensitif talent (FR-TAL-03). Otorisasi lewat TalentPolicy::updateSensitive.
 */
class TalentSensitiveDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * NPWP dan nomor rekening disimpan sebagai digit saja.
     */
    protected function prepareForValidation(): void
    {
        $digits = fn (string $key) => filled($this->input($key)) ? preg_replace('/\D+/', '', (string) $this->input($key)) : null;

        $this->merge([
            'npwp' => $digits('npwp'),
            'bank_account_number' => $digits('bank_account_number'),
            'bank_name' => filled($this->input('bank_name')) ? trim((string) $this->input('bank_name')) : null,
            'bank_account_holder' => filled($this->input('bank_account_holder')) ? trim((string) $this->input('bank_account_holder')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // NPWP 15 digit (format lama) atau 16 digit (NIK/format baru).
            'npwp' => ['nullable', 'regex:/^(\d{15}|\d{16})$/'],
            'bank_name' => ['nullable', 'string', 'max:100', 'required_with:bank_account_number'],
            'bank_account_number' => ['nullable', 'regex:/^\d{5,30}$/', 'required_with:bank_name'],
            'bank_account_holder' => ['nullable', 'string', 'max:150', 'required_with:bank_account_number'],
            'ktp_file' => ['nullable', ...StoreAttachment::RULES],
            'npwp_file' => ['nullable', ...StoreAttachment::RULES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'npwp' => 'NPWP',
            'bank_name' => 'nama bank',
            'bank_account_number' => 'nomor rekening',
            'bank_account_holder' => 'nama pemilik rekening',
            'ktp_file' => 'file KTP',
            'npwp_file' => 'file NPWP',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'npwp.regex' => 'NPWP harus 15 atau 16 digit.',
            'bank_account_number.regex' => 'Nomor rekening hanya berisi 5–30 digit angka.',
        ];
    }
}
