<?php

namespace App\Domain\Shared\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * PIC harus pengguna internal yang aktif. `$keepId` (PIC lama) tetap diterima
 * walau akunnya sudah dinonaktifkan, agar data lama dapat diubah tanpa
 * memaksa mengganti PIC.
 */
class ActiveInternalUser implements ValidationRule
{
    public function __construct(private readonly ?int $keepId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->keepId !== null && (int) $value === $this->keepId) {
            return;
        }

        $valid = is_numeric($value) && User::query()->internal()->where('is_active', true)->whereKey((int) $value)->exists();

        if (! $valid) {
            $fail('PIC harus pengguna internal yang aktif.');
        }
    }
}
