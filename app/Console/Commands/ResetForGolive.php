<?php

namespace App\Console\Commands;

use App\Domain\Setting\GoLive;
use App\Domain\Setting\Settings;
use App\Domain\User\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/**
 * SRS §10 butir 7: mengosongkan data UAT sebelum go-live. Mempertahankan master
 * data, role, hak akses (termasuk yang diatur dari UI), dan setelan ambang batas;
 * membuat ulang akun internal asli dari storage/app/golive-users.json; setiap akun
 * menerima email untuk mengatur password sendiri.
 *
 * Menolak berjalan setelah app:tandai-golive (golive_completed = true), di
 * APP_ENV=local, dan tanpa konfirmasi ketik RESET.
 */
class ResetForGolive extends Command
{
    public const USERS_FILE = 'golive-users.json';

    /** Tabel data bisnis dan data uji yang dikosongkan, urut dari anak ke induk agar aman dari foreign key. */
    public const BUSINESS_TABLES = [
        'activity_log', 'notifications', 'sessions', 'password_reset_tokens', 'system_errors',
        'jobs', 'failed_jobs', 'job_batches', 'reference_counters',
        'deliverable_notes', 'deliverable_status_histories', 'content_submissions', 'deliverables',
        'shipment_tracking_events', 'shipment_status_histories', 'shipment_notes', 'receipt_confirmations',
        'shipment_items', 'shipments',
        'payment_request_notes', 'payment_terms', 'payment_requests',
        'product_allocations', 'attachments', 'collaborations', 'campaigns',
        'talent_invitations', 'talent_social_accounts', 'talent_addresses', 'talent_niche', 'talents',
    ];

    /** Dikosongkan setelah tabel bisnis (anak dulu). */
    public const PRODUCT_TABLES = ['product_images', 'products'];

    /** Dipertahankan: master data, role & hak akses, setelan. Hanya untuk informasi di layar. */
    public const KEPT_TABLES = [
        'couriers', 'platforms', 'content_formats', 'niches', 'payment_types',
        'roles', 'permissions', 'role_has_permissions', 'settings', 'migrations',
    ];

    protected $signature = 'app:reset-for-golive
        {--pertahankan-produk : Jangan hapus master produk dan gambarnya (bila katalog asli sudah diinput saat UAT)}
        {--force : Lewati konfirmasi ketik RESET (untuk otomatisasi)}';

    protected $description = 'Kosongkan data UAT dan buat ulang akun internal asli sebelum go-live (SRS §10)';

    public function handle(): int
    {
        if (GoLive::completed()) {
            $this->error('Go-live sudah ditandai (golive_completed = true). Reset ditolak agar data asli tidak terhapus.');

            return self::FAILURE;
        }

        if (app()->environment('local')) {
            $this->error('Reset go-live tidak dijalankan di APP_ENV=local. Gunakan migrate:fresh --seed untuk lokal.');

            return self::FAILURE;
        }

        $users = $this->loadUsers();
        if ($users === null) {
            return self::FAILURE;
        }

        $keepProducts = (bool) $this->option('pertahankan-produk');
        $tables = array_values(array_filter(
            [...self::BUSINESS_TABLES, ...($keepProducts ? [] : self::PRODUCT_TABLES)],
            fn (string $table) => Schema::hasTable($table),
        ));

        $this->warn('Semua data berikut akan DIHAPUS PERMANEN:');
        $this->line('  '.implode(', ', $tables).', serta semua pengguna dan file unggahan'.($keepProducts ? ' (kecuali gambar produk)' : '').'.');
        $this->info('Dipertahankan: master data, role dan hak akses, setelan'.($keepProducts ? ', master produk' : '').'.');
        $this->line('Akun internal yang dibuat ulang: '.collect($users)->map(fn ($u) => "{$u['email']} ({$u['role']})")->implode(', '));

        if (! $this->option('force') && $this->ask('Ketik RESET untuk melanjutkan') !== 'RESET') {
            $this->warn('Dibatalkan. Tidak ada yang diubah.');

            return self::FAILURE;
        }

        // Foreign key dimatikan di luar transaksi (SQLite tidak mengizinkan mengubahnya di dalam transaksi).
        Schema::disableForeignKeyConstraints();
        DB::transaction(function () use ($tables) {
            foreach ($tables as $table) {
                DB::table($table)->truncate();
            }
            DB::table(config('permission.table_names.model_has_roles', 'model_has_roles'))->delete();
            DB::table(config('permission.table_names.model_has_permissions', 'model_has_permissions'))->delete();
            DB::table('settings')->update(['updated_by' => null]);
            DB::table('users')->delete();
        });
        Schema::enableForeignKeyConstraints();

        $this->clearUploads($keepProducts);
        Cache::flush();
        app(Settings::class)->flush();

        $created = $this->createUsers($users);

        $this->newLine();
        $this->info("Selesai. {$created} akun internal dibuat ulang dan menerima email untuk mengatur password.");
        $this->line('Setelah data awal siap, jalankan: php artisan app:tandai-golive');

        return self::SUCCESS;
    }

    /**
     * @return list<array{name: string, email: string, role: string}>|null
     */
    private function loadUsers(): ?array
    {
        $path = storage_path('app/'.self::USERS_FILE);
        if (! File::exists($path)) {
            $this->error('Berkas '.$path.' belum ada. Isi daftar akun internal asli, contoh:');
            $this->line('[{"name": "Nama Superadmin", "email": "superadmin@perusahaan.co.id", "role": "superadmin"}, {"name": "Nama Admin", "email": "admin@perusahaan.co.id", "role": "admin"}]');

            return null;
        }

        $users = json_decode(File::get($path), true);
        $roles = array_values(array_filter(array_map(fn (Role $r) => $r->value, Role::cases()), fn ($r) => $r !== Role::Talent->value));

        $validator = Validator::make(['users' => $users], [
            'users' => ['required', 'array', 'min:1'],
            'users.*.name' => ['required', 'string', 'max:255'],
            'users.*.email' => ['required', 'email', 'distinct:ignore_case'],
            'users.*.role' => ['required', 'in:'.implode(',', $roles)],
        ]);

        if ($validator->fails()) {
            $this->error('Isi '.self::USERS_FILE.' tidak valid:');
            foreach ($validator->errors()->all() as $message) {
                $this->line('  - '.$message);
            }

            return null;
        }

        if (! collect($users)->contains('role', Role::Superadmin->value)) {
            $this->error(self::USERS_FILE.' harus memuat minimal satu Superadmin.');

            return null;
        }

        return $users;
    }

    private function clearUploads(bool $keepProducts): void
    {
        foreach (['local', 'public'] as $disk) {
            $storage = Storage::disk($disk);
            foreach ($storage->directories() as $directory) {
                if ($keepProducts && $disk === 'public' && $directory === 'products') {
                    continue;
                }
                $storage->deleteDirectory($directory);
            }
            foreach ($storage->files() as $file) {
                if ($file !== '.gitignore') {
                    $storage->delete($file);
                }
            }
        }
    }

    /**
     * @param  list<array{name: string, email: string, role: string}>  $users
     */
    private function createUsers(array $users): int
    {
        $created = 0;

        foreach ($users as $row) {
            $user = User::query()->create([
                'name' => $row['name'],
                'email' => Str::lower(trim($row['email'])),
                // Password acak yang tidak pernah ditampilkan; pengguna mengatur sendiri lewat email.
                'password' => Str::password(40),
                'email_verified_at' => now(),
            ]);
            $user->syncRoles([$row['role']]);
            $created++;

            try {
                $status = Password::sendResetLink(['email' => $user->email]);
                if ($status !== Password::RESET_LINK_SENT) {
                    $this->warn("Email atur password untuk {$user->email} belum terkirim ({$status}). Kirim ulang dari halaman Lupa password.");
                }
            } catch (Throwable $e) {
                report($e);
                $this->warn("Email atur password untuk {$user->email} gagal: {$e->getMessage()}");
            }
        }

        return $created;
    }
}
