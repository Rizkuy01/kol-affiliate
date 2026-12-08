<?php

use App\Domain\ActivityLog\Concerns\LogsBusinessActivity;
use App\Domain\MasterData\Models\Niche;
use App\Domain\MasterData\Models\PaymentType;
use App\Domain\User\Enums\Role;
use App\Http\Resources\Internal\ActivityResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

/**
 * Model uji untuk memastikan atribut terenkripsi tidak pernah masuk log (FR-LOG-03).
 */
class ActivityLogTestSecret extends Model
{
    use LogsBusinessActivity;

    protected $table = 'activity_log_test_secrets';

    protected $fillable = ['name', 'bank_account_number'];

    protected function casts(): array
    {
        return ['bank_account_number' => 'encrypted'];
    }

    public static function activityEntityLabel(): string
    {
        return 'Rahasia';
    }

    protected function activityAttributes(): array
    {
        return ['name'];
    }

    protected function sensitiveActivityAttributes(): array
    {
        return ['bank_account_number' => 'Data rekening'];
    }
}

function lastActivity(): Activity
{
    return Activity::query()->latest('id')->firstOrFail();
}

beforeEach(function () {
    $this->superadmin = userWithRole(Role::Superadmin);
});

describe('perubahan data', function () {
    test('menambah master data mencatat pelaku dan nilainya', function () {
        $this->actingAs($this->superadmin)
            ->post('/app/pengaturan/master/niche', ['name' => 'Beauty', 'code' => 'beauty'])
            ->assertRedirect();

        $activity = lastActivity();

        expect($activity->log_name)->toBe('data')
            ->and($activity->event)->toBe('created')
            ->and($activity->description)->toBe('Niche "Beauty" ditambahkan')
            ->and($activity->causer->is($this->superadmin))->toBeTrue()
            ->and($activity->subject->is(Niche::firstWhere('code', 'beauty')))->toBeTrue()
            ->and($activity->properties['attributes'])->toMatchArray(['name' => 'Beauty', 'code' => 'beauty']);
    });

    test('perubahan hanya mencatat field yang berubah, dengan nilai lama dan baru', function () {
        $niche = Niche::create(['name' => 'Beauty', 'code' => 'beauty']);

        $this->actingAs($this->superadmin)
            ->put("/app/pengaturan/master/niche/{$niche->id}", ['name' => 'Beauty & Makeup', 'code' => 'beauty'])
            ->assertRedirect();

        $activity = lastActivity();

        expect($activity->event)->toBe('updated')
            ->and($activity->properties['attributes'])->toBe(['name' => 'Beauty & Makeup'])
            ->and($activity->properties['old'])->toBe(['name' => 'Beauty']);
    });

    test('menyimpan tanpa perubahan tidak membuat entri log', function () {
        $niche = Niche::create(['name' => 'Beauty', 'code' => 'beauty']);
        $before = Activity::count();

        $this->actingAs($this->superadmin)
            ->put("/app/pengaturan/master/niche/{$niche->id}", ['name' => 'Beauty', 'code' => 'beauty']);

        expect(Activity::count())->toBe($before);
    });

    test('tampilan Riwayat memakai label field dan nilai yang mudah dibaca', function () {
        $type = PaymentType::create(['name' => 'Fee', 'code' => 'fee', 'required_document_categories' => []]);
        $type->update(['required_document_categories' => ['invoice', 'ktp'], 'is_active' => false]);

        $row = ActivityResource::make(lastActivity())->resolve();

        expect($row['description'])->toBe('Jenis pembayaran "Fee" diubah')
            ->and($row['changes'])->toContain(['field' => 'Dokumen wajib', 'old' => 'Tidak ada', 'new' => 'Invoice, KTP'])
            ->and($row['changes'])->toContain(['field' => 'Aktif', 'old' => 'Ya', 'new' => 'Tidak']);
    });
});

describe('data terenkripsi (FR-LOG-03)', function () {
    beforeEach(function () {
        Schema::create('activity_log_test_secrets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('bank_account_number')->nullable();
            $table->timestamps();
        });
    });

    test('nilai rekening tidak pernah masuk log, hanya keterangan kelompoknya', function () {
        $secret = ActivityLogTestSecret::create(['name' => 'Rani', 'bank_account_number' => '1234567890']);
        $created = lastActivity();

        $secret->update(['bank_account_number' => '9876543210']);
        $updated = lastActivity();

        expect($created->properties['sensitive'])->toBe(['Data rekening'])
            ->and($updated->id)->not->toBe($created->id)
            ->and($updated->properties['sensitive'])->toBe(['Data rekening'])
            ->and($updated->properties->has('attributes'))->toBeTrue()
            ->and($updated->properties['attributes'])->toBe([]);

        $raw = Activity::query()->pluck('properties')->implode(' ');
        expect($raw)->not->toContain('1234567890')->not->toContain('9876543210');
    });

    test('mengubah field biasa tidak menandai data rekening berubah', function () {
        $secret = ActivityLogTestSecret::create(['name' => 'Rani', 'bank_account_number' => '1234567890']);
        $secret->update(['name' => 'Rani Putri']);

        expect(lastActivity()->properties->has('sensitive'))->toBeFalse();
    });
});

describe('pengguna', function () {
    test('membuat pengguna mencatat satu entri berisi role', function () {
        Notification::fake();

        $this->actingAs($this->superadmin)->post('/app/pengaturan/pengguna', [
            'name' => 'Budi', 'email' => 'budi@kol.test', 'role' => 'finance',
        ]);

        $user = User::firstWhere('email', 'budi@kol.test');
        $logs = Activity::query()->whereMorphedTo('subject', $user)->get();

        expect($logs)->toHaveCount(1)
            ->and($logs[0]->description)->toBe('Pengguna ditambahkan')
            ->and($logs[0]->properties['attributes'])->toMatchArray(['role' => 'finance', 'email' => 'budi@kol.test']);
    });

    test('perubahan role tercatat dengan role lama dan baru', function () {
        $user = userWithRole(Role::Admin);

        $this->actingAs($this->superadmin)->put("/app/pengaturan/pengguna/{$user->ulid}", [
            'name' => $user->name, 'email' => $user->email, 'role' => 'finance',
        ]);

        $row = ActivityResource::make(lastActivity())->resolve();

        expect($row['description'])->toBe('Role pengguna diubah')
            ->and($row['changes'])->toBe([['field' => 'Role', 'old' => 'Admin', 'new' => 'Finance']]);
    });

    test('halaman ubah pengguna menampilkan riwayat', function () {
        $user = userWithRole(Role::Admin);
        $user->update(['name' => 'Nama Baru']);

        $this->actingAs($this->superadmin)
            ->get("/app/pengaturan/pengguna/{$user->ulid}/edit")
            ->assertInertia(fn (Assert $page) => $page
                ->where('activities.0.description', 'Pengguna diubah')
                ->where('activities.0.changes.0.field', 'Nama'));
    });

    test('password dan waktu login tidak dicatat sebagai perubahan data', function () {
        $user = userWithRole(Role::Admin);
        $before = Activity::query()->where('log_name', 'data')->count();

        $user->update(['password' => 'rahasia-baru-123', 'last_login_at' => now()]);

        expect(Activity::query()->where('log_name', 'data')->count())->toBe($before);
    });
});

describe('autentikasi', function () {
    test('login dan logout tercatat', function () {
        $user = userWithRole(Role::Admin);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $login = lastActivity();

        $this->post('/logout');
        $logout = lastActivity();

        expect($login->log_name)->toBe('auth')
            ->and($login->event)->toBe('login')
            ->and($login->causer->is($user))->toBeTrue()
            ->and($login->properties['context'])->toHaveKey('ip')
            ->and($logout->event)->toBe('logout')
            ->and($logout->causer->is($user))->toBeTrue();
    });

    test('gagal login mencatat email yang dicoba tanpa password', function () {
        $user = userWithRole(Role::Admin);

        $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'salah-sekali-123']);

        $activity = lastActivity();

        expect($activity->event)->toBe('login_failed')
            ->and($activity->properties['context']['email'])->toBe($user->email)
            ->and(json_encode($activity->properties))->not->toContain('salah-sekali-123');
    });

    test('ganti password sendiri tercatat', function () {
        $user = userWithRole(Role::Admin);

        $this->actingAs($user)->put('/app/akun/password', [
            'current_password' => 'password',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertSessionHasNoErrors();

        expect(lastActivity()->event)->toBe('password_changed');
    });
});
