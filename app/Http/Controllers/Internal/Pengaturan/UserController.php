<?php

namespace App\Http\Controllers\Internal\Pengaturan;

use App\Domain\ActivityLog\ActivityHistory;
use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Shared\Support\PerPage;
use App\Domain\Shared\Support\SearchTerm;
use App\Domain\User\Actions\CreateInternalUser;
use App\Domain\User\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Internal\UserRequest;
use App\Http\Resources\Internal\ActivityResource;
use App\Http\Resources\Internal\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Manajemen pengguna internal oleh Superadmin (FR-AUTH-07, FR-SET-01).
 * Akun talent dikelola dari modul Talent melalui undangan, bukan dari sini.
 */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(array_map(fn (Role $r) => $r->value, Role::internal()))],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $users = User::query()
            ->internal()
            ->with('roles')
            ->when($filters['cari'] ?? null, fn (Builder $query, string $term) => $this->search($query, $term))
            ->when($filters['role'] ?? null, fn (Builder $query, string $role) => $query->role($role))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('is_active', $status === 'aktif'))
            ->orderBy('name')
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (User $user) => UserResource::make($user)->resolve($request));

        return Inertia::render('internal/pengaturan/pengguna/index', [
            'users' => $users,
            'filters' => [
                'cari' => $filters['cari'] ?? '',
                'role' => $filters['role'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'roles' => $this->roleOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('internal/pengaturan/pengguna/form', [
            'user' => null,
            'roles' => $this->roleOptions(),
        ]);
    }

    public function store(UserRequest $request, CreateInternalUser $createUser): RedirectResponse
    {
        $user = $createUser->handle(
            $request->validated('name'),
            $request->validated('email'),
            $request->role(),
        );

        return to_route('internal.pengaturan.pengguna.index')
            ->with('success', "Akun {$user->name} dibuat. Tautan untuk mengatur password telah dikirim ke {$user->email}.");
    }

    public function edit(Request $request, User $user, ActivityHistory $history): Response
    {
        $this->ensureInternal($user);

        return Inertia::render('internal/pengaturan/pengguna/form', [
            'user' => UserResource::make($user->load('roles'))->resolve($request),
            'roles' => $this->roleOptions(),
            'activities' => $request->user()->can('activity_log.view')
                ? ActivityResource::collection($history->for($user))->resolve($request)
                : null,
        ]);
    }

    public function update(UserRequest $request, User $user, ActivityRecorder $recorder): RedirectResponse
    {
        $this->ensureInternal($user);

        $role = $request->role();

        if ($request->user()->is($user) && $user->role() !== $role) {
            throw ValidationException::withMessages(['role' => 'Anda tidak dapat mengubah role akun sendiri.']);
        }

        $oldRole = $user->role();

        $user->update($request->safe()->only(['name', 'email']));

        if ($oldRole !== $role) {
            $user->syncRoles([$role->value]);
            $recorder->changes($user, 'Role pengguna diubah', ['role' => $role->value], ['role' => $oldRole?->value]);
        }

        return to_route('internal.pengaturan.pengguna.index')->with('success', "Akun {$user->name} diperbarui.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $this->ensureInternal($user);

        if ($request->user()->is($user)) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active
            ? "Akun {$user->name} diaktifkan kembali."
            : "Akun {$user->name} dinonaktifkan. Riwayat aktivitasnya tetap tersimpan.");
    }

    public function sendSetupLink(User $user, CreateInternalUser $createUser, ActivityRecorder $recorder): RedirectResponse
    {
        $this->ensureInternal($user);

        if (! $user->is_active) {
            return back()->with('error', 'Aktifkan akun terlebih dahulu sebelum mengirim tautan password.');
        }

        $createUser->sendSetupLink($user);
        $recorder->action($user, 'password_link_sent', 'Tautan atur password dikirim');

        return back()->with('success', "Tautan untuk mengatur password dikirim ke {$user->email}.");
    }

    private function ensureInternal(User $user): void
    {
        abort_unless($user->isInternal(), 404);
    }

    /**
     * Pencarian global: nama, email, role, dan status.
     *
     * @param  Builder<User>  $query
     */
    private function search(Builder $query, string $term): void
    {
        $like = SearchTerm::like($term);
        $roles = SearchTerm::matchingKeys(
            collect(Role::internal())->mapWithKeys(fn (Role $r) => [$r->value => $r->label()])->all(),
            $term,
        );
        $states = SearchTerm::matchingActiveStates($term);

        $query->where(function (Builder $q) use ($like, $roles, $states) {
            $q->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(email) LIKE ?', [$like]);

            if ($roles !== []) {
                $q->orWhereHas('roles', fn (Builder $r) => $r->whereIn('name', $roles));
            }

            if ($states !== []) {
                $q->orWhereIn('is_active', $states);
            }
        });
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function roleOptions(): array
    {
        return array_map(fn (Role $r) => ['value' => $r->value, 'label' => $r->label()], Role::internal());
    }
}
