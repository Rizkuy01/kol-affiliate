<?php

use App\Domain\Setting\Actions\AlertFailedJob;
use App\Domain\Setting\ErrorRecorder;
use App\Domain\Setting\Models\SystemError;
use App\Domain\Setting\Notifications\QueueJobFailed;
use App\Domain\Setting\Notifications\SystemErrorOccurred;
use App\Domain\User\Enums\Role;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Error aplikasi: halaman error bergaya aplikasi, pencatatan ke Pengaturan → Sistem,
| dan peringatan untuk pemantau sistem (N-16 error, N-17 job gagal).
*/

beforeEach(function () {
    config(['app.debug' => false]);
    ErrorRecorder::$inQueueJob = false;
    $this->superadmin = userWithRole(Role::Superadmin);

    Route::middleware('web')->get('/_uji/error', fn () => throw new RuntimeException('Koneksi ke layanan gagal'));
});

describe('halaman error', function () {
    test('404 memakai halaman error aplikasi dengan tautan ke login untuk tamu', function () {
        $this->get('/tidak-ada-halaman-ini')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('error')
                ->where('status', 404)
                ->where('reference', null)
                ->where('home', route('login')));
    });

    test('403 mengarahkan kembali ke beranda pengguna', function () {
        $admin = userWithRole(Role::Admin);

        $this->actingAs($admin)
            ->get('/app/pengaturan/sistem')
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 403)->where('home', $admin->homeUrl()));
    });

    test('500 menampilkan kode error yang sama dengan catatan di Sistem', function () {
        $response = $this->get('/_uji/error')->assertStatus(500);

        $error = SystemError::sole();
        $response->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 500)->where('reference', $error->reference()));

        expect($error->reference())->toStartWith('ERR-')
            ->and($error->exception)->toBe(RuntimeException::class)
            ->and($error->message)->toBe('Koneksi ke layanan gagal')
            ->and($error->url)->toEndWith('/_uji/error')
            ->and($error->method)->toBe('GET')
            ->and($error->occurrences)->toBe(1);
    });

    test('saat debug aktif, error 500 tetap memakai halaman debug Laravel', function () {
        config(['app.debug' => true]);

        $this->get('/_uji/error')->assertStatus(500)->assertDontSee('"component":"error"', false);
    });

    test('permintaan JSON tetap mendapat respons JSON', function () {
        $this->getJson('/tidak-ada-halaman-ini')->assertNotFound()->assertJsonStructure(['message']);
    });
});

describe('pencatatan dan peringatan error (N-16)', function () {
    test('error baru memberi tahu pemantau sistem, kejadian berikutnya hanya menambah hitungan', function () {
        Notification::fake();
        $admin = userWithRole(Role::Admin);

        $this->get('/_uji/error');
        $this->get('/_uji/error');

        expect(SystemError::sole()->occurrences)->toBe(2);
        Notification::assertSentToTimes($this->superadmin, SystemErrorOccurred::class, 1);
        Notification::assertNotSentTo($admin, SystemErrorOccurred::class);

        Notification::assertSentTo($this->superadmin, SystemErrorOccurred::class, function (SystemErrorOccurred $n) {
            $data = $n->toDatabase($this->superadmin);

            return $data['url'] === route('internal.pengaturan.sistem', ['error' => SystemError::sole()->id], false)
                && str_contains($data['body'], SystemError::sole()->reference());
        });
    });

    test('error yang sudah ditandai selesai lalu muncul lagi dibuka kembali dan diberitahukan', function () {
        Notification::fake();
        $this->get('/_uji/error');
        SystemError::sole()->forceFill(['resolved_at' => now(), 'resolved_by' => $this->superadmin->id])->save();

        $this->get('/_uji/error');

        $error = SystemError::sole();
        expect($error->resolved_at)->toBeNull()->and($error->occurrences)->toBe(2);
        Notification::assertSentToTimes($this->superadmin, SystemErrorOccurred::class, 2);
    });

    test('error di dalam job antrean dicatat tanpa peringatan tersendiri', function () {
        Notification::fake();
        ErrorRecorder::$inQueueJob = true;

        report(new RuntimeException('SMTP timeout'));

        expect(SystemError::count())->toBe(1);
        Notification::assertNothingSent();
    });

    test('gagal mencatat tidak menimbulkan error baru', function () {
        DB::statement('DROP TABLE system_errors');

        report(new RuntimeException('Tabel belum ada'));

        expect(true)->toBeTrue();
    });
});

describe('peringatan job gagal (N-17)', function () {
    function failedJobEvent(string $name, string $uuid): JobFailed
    {
        $job = Mockery::mock(Job::class);
        $job->shouldReceive('resolveName')->andReturn($name);
        $job->shouldReceive('uuid')->andReturn($uuid);

        return new JobFailed('database', $job, new RuntimeException("Connection refused\n#0 trace"));
    }

    test('job gagal memberi tahu pemantau, paling banyak sekali per jam per jenis job', function () {
        Notification::fake();
        Cache::flush();
        $uuid = (string) Str::uuid();

        app(AlertFailedJob::class)->handle(failedJobEvent('App\\Notifications\\Undangan', $uuid));
        app(AlertFailedJob::class)->handle(failedJobEvent('App\\Notifications\\Undangan', (string) Str::uuid()));
        app(AlertFailedJob::class)->handle(failedJobEvent('App\\Notifications\\Lain', (string) Str::uuid()));

        Notification::assertSentToTimes($this->superadmin, QueueJobFailed::class, 2);
        Notification::assertSentTo($this->superadmin, QueueJobFailed::class, function (QueueJobFailed $n) use ($uuid) {
            $data = $n->toDatabase($this->superadmin);

            return $n->uuid !== $uuid || ($data['url'] === route('internal.pengaturan.sistem', ['job' => $uuid], false) && $data['body'] === 'Undangan: Connection refused');
        });
    });
});

describe('Pengaturan → Sistem dan penanda header', function () {
    test('error belum ditangani tampil di halaman Sistem beserta detailnya', function () {
        $this->get('/_uji/error');
        $error = SystemError::sole();

        $this->actingAs($this->superadmin)
            ->get("/app/pengaturan/sistem?error={$error->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->has('errors', 1)
                ->where('errors.0.reference', $error->reference())
                ->where('errors.0.trace', null)
                ->where('selectedError.id', $error->id)
                ->where('selectedError.message', 'Koneksi ke layanan gagal')
                ->where('selectedError.trace', fn ($trace) => is_string($trace) && $trace !== '')
                ->where('systemAlert', ['errors' => 1, 'failedJobs' => 0]));
    });

    test('menandai selesai menghilangkan error dari daftar dan penanda header', function () {
        $this->get('/_uji/error');
        $error = SystemError::sole();

        $this->actingAs($this->superadmin)
            ->patch("/app/pengaturan/sistem/error/{$error->id}/selesai")
            ->assertRedirect(route('internal.pengaturan.sistem'))
            ->assertSessionHas('success', "{$error->reference()} ditandai selesai.");

        expect($error->fresh()->resolved_at)->not->toBeNull()
            ->and($error->fresh()->resolved_by)->toBe($this->superadmin->id);

        $this->actingAs($this->superadmin)
            ->get('/app/pengaturan/sistem')
            ->assertInertia(fn (Assert $page) => $page->has('errors', 0)->where('resolvedErrors', 1)->where('systemAlert', null));
    });

    test('job gagal 24 jam terakhir ikut dihitung di penanda header', function () {
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(), 'connection' => 'database', 'queue' => 'default',
            'payload' => '{}', 'exception' => 'RuntimeException: x', 'failed_at' => now(),
        ]);

        $this->actingAs($this->superadmin)
            ->get('/app')
            ->assertInertia(fn (Assert $page) => $page->where('systemAlert', ['errors' => 0, 'failedJobs' => 1]));
    });

    test('pengguna tanpa "Pantau sistem" tidak melihat penanda dan tidak dapat menandai selesai', function () {
        $this->get('/_uji/error');
        $admin = userWithRole(Role::Admin);

        $this->actingAs($admin)->get('/app')->assertInertia(fn (Assert $page) => $page->where('systemAlert', null));
        $this->actingAs($admin)->patch('/app/pengaturan/sistem/error/'.SystemError::sole()->id.'/selesai')->assertForbidden();
    });

    test('error lama dipangkas: selesai lebih dari 30 hari atau tidak muncul lagi 90 hari', function () {
        $base = ['exception' => 'E', 'message' => 'm', 'file' => 'f', 'line' => 1, 'first_seen_at' => now()->subDays(100)];
        SystemError::query()->create($base + ['fingerprint' => sha1('a'), 'last_seen_at' => now()->subDays(40), 'resolved_at' => now()->subDays(31)]);
        SystemError::query()->create($base + ['fingerprint' => sha1('b'), 'last_seen_at' => now()->subDays(91)]);
        $keep = SystemError::query()->create($base + ['fingerprint' => sha1('c'), 'last_seen_at' => now()->subDays(10)]);

        $this->artisan('model:prune', ['--model' => [SystemError::class]])->assertSuccessful();

        expect(SystemError::pluck('id')->all())->toBe([$keep->id]);
    });
});
