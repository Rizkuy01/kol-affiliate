<?php

namespace App\Http\Controllers\Portal;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\MasterData\Models\Platform;
use App\Domain\Portal\Actions\UpdateTalentProfile;
use App\Domain\Talent\Models\TalentAddress;
use App\Domain\Talent\Models\TalentSocialAccount;
use App\Http\Requests\Internal\TalentRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Profil di portal (FR-PTL-09/10): talent dapat mengubah nomor telepon, alamat pengiriman,
 * akun sosial media, dan password. Nama, email, dan rekening diubah lewat tim.
 */
class ProfileController extends PortalController
{
    public function show(Request $request): Response
    {
        $talent = $this->talent($request)->load(['addresses', 'socialAccounts.platform']);

        return Inertia::render('portal/profil', [
            'profile' => [
                'name' => $talent->name,
                'email' => $request->user()->email,
                'phone' => $talent->phone,
                'types' => array_values(array_filter([$talent->is_kol ? 'KOL' : null, $talent->is_affiliate ? 'Affiliate' : null])),
                'social_accounts' => $talent->socialAccounts->map(fn (TalentSocialAccount $account) => [
                    'id' => $account->id,
                    'platform_id' => $account->platform_id,
                    'platform' => $account->platform?->name,
                    'username' => $account->username,
                    'url' => $account->url,
                    'followers' => $account->followers,
                ])->values(),
            ],
            'addresses' => $talent->addresses
                ->sortByDesc('is_primary')
                ->map(fn (TalentAddress $address) => [
                    'id' => $address->id,
                    'label' => $address->label,
                    'recipient_name' => $address->recipient_name,
                    'phone' => $address->phone,
                    'address_line' => $address->address_line,
                    'city' => $address->city,
                    'province' => $address->province,
                    'postal_code' => $address->postal_code,
                    'is_primary' => $address->is_primary,
                ])->values(),
            'maxAddresses' => UpdateTalentProfile::MAX_ADDRESSES,
            'maxSocialAccounts' => UpdateTalentProfile::MAX_SOCIAL_ACCOUNTS,
            'platforms' => Platform::query()
                ->where(fn (Builder $q) => $q->where('is_active', true)->orWhereIn('id', $talent->socialAccounts->pluck('platform_id')))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Platform $platform) => ['value' => (string) $platform->id, 'label' => $platform->name])
                ->values(),
        ]);
    }

    public function updatePhone(Request $request, UpdateTalentProfile $update): RedirectResponse
    {
        $data = $request->validate(
            ['phone' => ['required', 'string', TalentRequest::PHONE_RULE]],
            ['phone.regex' => 'Format nomor tidak valid. Contoh: 0812-3456-7890.'],
            ['phone' => 'Nomor telepon'],
        );

        $update->phone($this->talent($request), $data['phone'], $request->user());

        return back()->with('success', 'Nomor telepon disimpan.');
    }

    public function storeAddress(Request $request, UpdateTalentProfile $update): RedirectResponse
    {
        $update->saveAddress($this->talent($request), null, $this->validatedAddress($request), $request->user());

        return back()->with('success', 'Alamat ditambahkan.');
    }

    public function updateAddress(Request $request, int $address, UpdateTalentProfile $update): RedirectResponse
    {
        $talent = $this->talent($request);
        $model = $talent->addresses()->findOrFail($address);

        $update->saveAddress($talent, $model, $this->validatedAddress($request), $request->user());

        return back()->with('success', 'Alamat disimpan.');
    }

    public function setPrimaryAddress(Request $request, int $address, UpdateTalentProfile $update): RedirectResponse
    {
        $talent = $this->talent($request);
        $update->setPrimary($talent, $talent->addresses()->findOrFail($address), $request->user());

        return back()->with('success', 'Alamat utama diubah.');
    }

    public function destroyAddress(Request $request, int $address, UpdateTalentProfile $update): RedirectResponse
    {
        $talent = $this->talent($request);
        $update->deleteAddress($talent, $talent->addresses()->findOrFail($address), $request->user());

        return back()->with('success', 'Alamat dihapus.');
    }

    public function storeSocialAccount(Request $request, UpdateTalentProfile $update): RedirectResponse
    {
        $update->saveSocialAccount($this->talent($request), null, $this->validatedSocialAccount($request), $request->user());

        return back()->with('success', 'Akun sosial media ditambahkan.');
    }

    public function updateSocialAccount(Request $request, int $account, UpdateTalentProfile $update): RedirectResponse
    {
        $talent = $this->talent($request);
        $update->saveSocialAccount($talent, $talent->socialAccounts()->findOrFail($account), $this->validatedSocialAccount($request), $request->user());

        return back()->with('success', 'Akun sosial media disimpan.');
    }

    public function destroySocialAccount(Request $request, int $account, UpdateTalentProfile $update): RedirectResponse
    {
        $talent = $this->talent($request);
        $update->deleteSocialAccount($talent, $talent->socialAccounts()->findOrFail($account), $request->user());

        return back()->with('success', 'Akun sosial media dihapus.');
    }

    public function updatePassword(Request $request, ActivityRecorder $recorder): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ], [], ['current_password' => 'Password saat ini', 'password' => 'Password baru']);

        $request->user()->update(['password' => $validated['password']]);
        $recorder->auth('password_changed', 'Password diubah', $request->user(), ['ip' => $request->ip()]);

        return back()->with('success', 'Password berhasil diubah.');
    }

    /**
     * @return array{platform_id: int, username: string, url?: string|null, followers?: int|null}
     */
    private function validatedSocialAccount(Request $request): array
    {
        return $request->validate([
            'platform_id' => ['required', 'integer', Rule::exists('platforms', 'id')],
            'username' => ['required', 'string', 'max:100', 'regex:/^@?[A-Za-z0-9._-]+$/'],
            'url' => ['nullable', 'url:http,https', 'max:255'],
            'followers' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'url.url' => 'Link profil harus diawali https://',
        ], [
            'platform_id' => 'Platform',
            'username' => 'Username',
            'url' => 'Link profil',
            'followers' => 'Jumlah followers',
        ]);
    }

    /**
     * @return array{label: string, recipient_name: string, phone: string, address_line: string, city: string, province: string, postal_code?: string|null, is_primary?: bool}
     */
    private function validatedAddress(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', TalentRequest::PHONE_RULE],
            'address_line' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'digits:5'],
            'is_primary' => ['boolean'],
        ], [
            'phone.regex' => 'Format telepon tidak valid. Contoh: 0812-3456-7890.',
            'postal_code.digits' => 'Kode pos harus 5 angka.',
        ], [
            'label' => 'Label alamat',
            'recipient_name' => 'Nama penerima',
            'phone' => 'Telepon penerima',
            'address_line' => 'Alamat lengkap',
            'city' => 'Kota/kabupaten',
            'province' => 'Provinsi',
            'postal_code' => 'Kode pos',
        ]);
    }
}
