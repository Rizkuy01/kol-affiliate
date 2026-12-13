<?php

namespace App\Http\Controllers\Internal\Pengaturan;

use App\Domain\User\Actions\UpdateRolePermissions;
use App\Domain\User\Enums\Role as RoleEnum;
use App\Domain\User\Permissions;
use App\Http\Controllers\Controller;
use App\Http\Resources\Internal\ActivityResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

/**
 * Pengaturan → Hak akses: matriks permission per role, diatur Superadmin (`roles.manage`).
 * Menu, route, dan tombol mengikuti permission, jadi perubahan di sini langsung berlaku.
 */
class RolePermissionController extends Controller
{
    /** Jumlah riwayat perubahan yang ditampilkan di halaman. */
    private const HISTORY_LIMIT = 30;

    public function index(Request $request): Response
    {
        $roles = Permissions::configurableRoles();
        $models = Role::query()->with('permissions')->whereIn('name', array_map(fn (RoleEnum $r) => $r->value, $roles))->get()->keyBy('name');

        return Inertia::render('internal/pengaturan/hak-akses', [
            'roles' => array_map(fn (RoleEnum $role) => [
                'value' => $role->value,
                'label' => $role->label(),
                'users' => $models[$role->value]?->users()->count() ?? 0,
            ], $roles),
            'groups' => collect(Permissions::GROUPS)->map(fn (array $permissions, string $group) => [
                'label' => $group,
                'permissions' => collect($permissions)->map(fn (array $info, string $name) => [
                    'name' => $name,
                    'label' => $info[0],
                    'description' => $info[1],
                    'note' => $info[2] ?? null,
                    'locks' => collect($roles)->mapWithKeys(fn (RoleEnum $role) => [$role->value => Permissions::lockReason($role, $name)])->filter()->all(),
                ])->values()->all(),
            ])->values()->all(),
            'matrix' => collect($roles)->mapWithKeys(fn (RoleEnum $role) => [
                $role->value => array_values(array_intersect(
                    Permissions::configurable(),
                    $models[$role->value]?->permissions->pluck('name')->all() ?? [],
                )),
            ])->all(),
            'defaults' => collect($roles)->mapWithKeys(fn (RoleEnum $role) => [
                $role->value => array_values(array_intersect(Permissions::configurable(), Permissions::defaultsFor($role))),
            ])->all(),
            'requires' => Permissions::REQUIRES,
            'conflicts' => Permissions::CONFLICTS,
            'activities' => ActivityResource::collection(
                Activity::query()
                    ->where('subject_type', (new Role)->getMorphClass())
                    ->with('causer')
                    ->latest('id')
                    ->limit(self::HISTORY_LIMIT)
                    ->get(),
            )->resolve($request),
        ]);
    }

    public function update(Request $request, UpdateRolePermissions $action): RedirectResponse
    {
        $roles = array_map(fn (RoleEnum $r) => $r->value, Permissions::configurableRoles());

        $data = $request->validate([
            'matrix' => ['required', 'array'],
            'matrix.*' => ['present', 'array'],
            'matrix.*.*' => ['string', Rule::in(Permissions::configurable())],
        ]);

        $unknownRoles = array_diff(array_keys($data['matrix']), $roles);
        abort_if($unknownRoles !== [], 422, 'Role tidak dapat diatur.');

        $changed = $action->handle(array_map(fn (array $p) => array_values($p), $data['matrix']));

        return back()->with('success', $changed === 0 ? 'Tidak ada perubahan hak akses.' : "Hak akses {$changed} role disimpan.");
    }

    public function reset(string $role, UpdateRolePermissions $action): RedirectResponse
    {
        $enum = RoleEnum::tryFrom($role);
        abort_unless($enum && in_array($enum, Permissions::configurableRoles(), true), 404);

        $changed = $action->reset($enum);

        return back()->with('success', $changed === 0
            ? "Hak akses {$enum->label()} sudah sesuai default."
            : "Hak akses {$enum->label()} dikembalikan ke default.");
    }
}
