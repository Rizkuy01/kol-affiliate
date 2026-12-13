<?php

namespace App\Domain\Portal\Actions;

use App\Domain\Notification\Notifications\TalentProfileChanged;
use App\Domain\Notification\Support\Notifier;
use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Models\TalentAddress;
use App\Domain\Talent\Models\TalentSocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Perubahan profil oleh talent dari portal (FR-PTL-09): nomor telepon, alamat pengiriman,
 * dan akun sosial media.
 * Riwayat tercatat otomatis lewat log aktivitas talent/alamat; tim diberi tahu lewat N-13.
 */
class UpdateTalentProfile
{
    public const MAX_ADDRESSES = 10;

    public const MAX_SOCIAL_ACCOUNTS = 20;

    public function __construct(private readonly Notifier $notifier) {}

    public function phone(Talent $talent, string $phone, User $user): void
    {
        $talent->phone = $phone;
        if (! $talent->isDirty('phone')) {
            return;
        }

        $talent->save();
        $this->notify($talent, 'nomor telepon', $user);
    }

    /**
     * @param  array{label: string, recipient_name: string, phone: string, address_line: string, city: string, province: string, postal_code?: string|null, is_primary?: bool}  $data
     */
    public function saveAddress(Talent $talent, ?TalentAddress $address, array $data, User $user): TalentAddress
    {
        return DB::transaction(function () use ($talent, $address, $data, $user) {
            $makePrimary = (bool) ($data['is_primary'] ?? false);
            unset($data['is_primary']);

            if ($address) {
                $address->update($data);
            } else {
                if ($talent->addresses()->count() >= self::MAX_ADDRESSES) {
                    throw ValidationException::withMessages(['address_line' => 'Maksimal '.self::MAX_ADDRESSES.' alamat. Hapus alamat yang tidak dipakai.']);
                }
                // Alamat pertama otomatis menjadi alamat utama.
                $makePrimary = $makePrimary || ! $talent->addresses()->exists();
                $address = $talent->addresses()->create($data);
            }

            if ($makePrimary && ! $address->is_primary) {
                $this->markPrimary($talent, $address);
            }

            $this->notify($talent, 'alamat pengiriman', $user);

            return $address;
        });
    }

    public function setPrimary(Talent $talent, TalentAddress $address, User $user): void
    {
        if ($address->is_primary) {
            return;
        }

        DB::transaction(function () use ($talent, $address, $user) {
            $this->markPrimary($talent, $address);
            $this->notify($talent, 'alamat utama', $user);
        });
    }

    public function deleteAddress(Talent $talent, TalentAddress $address, User $user): void
    {
        if ($address->is_primary) {
            throw ValidationException::withMessages(['address' => 'Alamat utama tidak dapat dihapus. Jadikan alamat lain sebagai utama terlebih dahulu.']);
        }

        // Pengiriman lama menyimpan salinan alamat, jadi tidak ikut berubah.
        $address->delete();
        $this->notify($talent, 'alamat pengiriman', $user);
    }

    /**
     * @param  array{platform_id: int, username: string, url?: string|null, followers?: int|null}  $data
     */
    public function saveSocialAccount(Talent $talent, ?TalentSocialAccount $account, array $data, User $user): TalentSocialAccount
    {
        return DB::transaction(function () use ($talent, $account, $data, $user) {
            $candidate = new TalentSocialAccount(['username' => $data['username']]);
            $duplicate = $talent->socialAccounts()
                ->where('platform_id', $data['platform_id'])
                ->where('username', $candidate->username)
                ->when($account, fn ($q) => $q->whereKeyNot($account->id))
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['username' => 'Akun ini sudah terdaftar.']);
            }

            if ($account) {
                $account->update($data);
            } else {
                if ($talent->socialAccounts()->count() >= self::MAX_SOCIAL_ACCOUNTS) {
                    throw ValidationException::withMessages(['username' => 'Maksimal '.self::MAX_SOCIAL_ACCOUNTS.' akun sosial media.']);
                }
                $account = $talent->socialAccounts()->create($data);
            }

            $this->notify($talent, 'akun sosial media', $user);

            return $account;
        });
    }

    public function deleteSocialAccount(Talent $talent, TalentSocialAccount $account, User $user): void
    {
        $account->delete();
        $this->notify($talent, 'akun sosial media', $user);
    }

    private function markPrimary(Talent $talent, TalentAddress $address): void
    {
        // Alamat lain dilepas tanpa event agar riwayat hanya mencatat alamat yang dijadikan utama.
        $talent->addresses()->whereKeyNot($address->id)->where('is_primary', true)->update(['is_primary' => false]);
        $address->update(['is_primary' => true]);
    }

    private function notify(Talent $talent, string $change, User $user): void
    {
        $this->notifier->send(Notifier::talentTeam($talent), new TalentProfileChanged($talent, $change), $user);
    }
}
