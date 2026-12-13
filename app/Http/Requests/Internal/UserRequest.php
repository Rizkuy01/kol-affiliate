<?php

namespace App\Http\Requests\Internal;

use App\Domain\User\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validasi form akun internal (FR-AUTH-07). Otorisasi lewat middleware `permission:users.manage`.
 */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique(User::class, 'email')->ignore($user?->id),
            ],
            'role' => ['required', Rule::in(array_map(fn (Role $r) => $r->value, Role::internal()))],
        ];
    }

    public function role(): Role
    {
        return Role::from($this->validated('role'));
    }
}
