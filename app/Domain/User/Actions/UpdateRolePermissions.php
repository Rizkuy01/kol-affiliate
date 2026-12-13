<?php

namespace App\Domain\User\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\User\Enums\Role as RoleEnum;
use App\Domain\User\Permissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menyimpan hak akses role dari Pengaturan → Hak akses.
 *
 * - Permission wajib (Permissions::REQUIRES) otomatis ikut ditambahkan.
 * - Aturan pengaman (khusus Superadmin, BRL-17, BRL-09) ditolak dengan pesan jelas;
 *   bila satu role melanggar, tidak ada yang disimpan.
 * - Hanya permission yang tampil di halaman yang diubah; permission lain milik role tetap.
 * - Setiap role yang berubah dicatat di log aktivitas: apa yang ditambahkan dan dicabut.
 */
class UpdateRolePermissions
{
    public function __construct(private readonly ActivityRecorder $recorder) {}

    /**
     * @param  array<string, list<string>>  $matrix  Nilai role => permission yang dicentang.
     * @return int Jumlah role yang berubah.
     */
    public function handle(array $matrix, string $description = 'Hak akses :role diubah'): int
    {
        $configurable = Permissions::configurable();
        $targets = [];
        $errors = [];

        foreach ($matrix as $roleName => $permissions) {
            $role = RoleEnum::tryFrom($roleName);

            if (! $role || ! in_array($role, Permissions::configurableRoles(), true)) {
                $errors["matrix.{$roleName}"] = 'Role tidak dapat diatur.';

                continue;
            }

            $unknown = array_diff($permissions, $configurable);
            if ($unknown !== []) {
                $errors["matrix.{$roleName}"] = 'Hak akses tidak dikenal: '.implode(', ', $unknown).'.';

                continue;
            }

            $permissions = Permissions::withRequirements($permissions);
            $violations = Permissions::violations($role, $permissions);

            if ($violations !== []) {
                $errors["matrix.{$roleName}"] = $role->label().': '.implode(' ', $violations);

                continue;
            }

            $targets[$roleName] = [$role, $permissions];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $changed = 0;

        DB::transaction(function () use ($targets, $configurable, $description, &$changed) {
            foreach ($targets as $roleName => [$enum, $permissions]) {
                $model = Role::findByName($roleName, 'web');
                $current = $model->permissions()->pluck('name')->all();
                $currentConfigurable = array_values(array_intersect($current, $configurable));

                $added = array_values(array_diff($permissions, $currentConfigurable));
                $removed = array_values(array_diff($currentConfigurable, $permissions));

                if ($added === [] && $removed === []) {
                    continue;
                }

                // Permission di luar halaman (mis. akses portal) dipertahankan apa adanya.
                $model->syncPermissions([...array_diff($current, $configurable), ...$permissions]);
                $changed++;

                $this->recorder->changes(
                    $model,
                    str_replace(':role', $enum->label(), $description),
                    array_filter([
                        'Ditambahkan' => $this->labels($added),
                        'Dicabut' => $this->labels($removed),
                    ]),
                    event: 'permissions_updated',
                );
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $changed;
    }

    /**
     * Mengembalikan satu role ke matriks default.
     */
    public function reset(RoleEnum $role): int
    {
        $defaults = array_values(array_intersect(Permissions::defaultsFor($role), Permissions::configurable()));

        return $this->handle([$role->value => $defaults], 'Hak akses :role dikembalikan ke default');
    }

    /**
     * @param  list<string>  $permissions
     * @return list<string>
     */
    private function labels(array $permissions): array
    {
        $order = array_flip(Permissions::configurable());
        usort($permissions, fn (string $a, string $b) => $order[$a] <=> $order[$b]);

        return array_map(Permissions::label(...), $permissions);
    }
}
