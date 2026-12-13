<?php

use App\Domain\Shared\Models\Attachment;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Storage::fake('local');
    $this->talent = Talent::factory()->create();
});

describe('ubah data sensitif (FR-TAL-03)', function () {
    test('Admin dan Finance dapat mengubah; NPWP dan rekening dinormalkan ke digit', function (Role $role) {
        $this->actingAs(userWithRole($role))->post("/app/talent/{$this->talent->ulid}/data-sensitif", [
            'npwp' => '01.234.567.8-901.000',
            'bank_name' => 'BCA',
            'bank_account_number' => '123-456-7890',
            'bank_account_holder' => 'Nadia Kusuma',
        ])->assertSessionHasNoErrors();

        $talent = $this->talent->fresh();

        expect($talent->npwp)->toBe('012345678901000')
            ->and($talent->bank_account_number)->toBe('1234567890')
            ->and($talent->bank_account_holder)->toBe('Nadia Kusuma');
    })->with([Role::Admin, Role::Finance]);

    test('role lain tidak dapat mengubah', function (Role $role) {
        $this->actingAs(userWithRole($role))
            ->post("/app/talent/{$this->talent->ulid}/data-sensitif", ['npwp' => '012345678901000'])
            ->assertForbidden();
    })->with([Role::Superadmin, Role::Management]);

    test('log hanya mencatat kelompok yang berubah, tanpa nilainya (FR-LOG-03)', function () {
        $this->actingAs(userWithRole(Role::Admin))->post("/app/talent/{$this->talent->ulid}/data-sensitif", [
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'Nadia Kusuma',
        ]);

        $activity = Activity::query()->whereMorphedTo('subject', $this->talent)->latest('id')->first();

        expect($activity->properties['sensitive'])->toBe(['Data rekening'])
            ->and(json_encode($activity->properties))->not->toContain('1234567890')->not->toContain('BCA');
    });

    test('nomor rekening tanpa nama bank ditolak', function () {
        $this->actingAs(userWithRole(Role::Admin))
            ->post("/app/talent/{$this->talent->ulid}/data-sensitif", ['bank_account_number' => '1234567890'])
            ->assertSessionHasErrors(['bank_name', 'bank_account_holder']);
    });
});

describe('dokumen KTP/NPWP (SRS §3.8, §6.4)', function () {
    test('file disimpan di disk privat dengan path berbasis ULID; file lama diganti', function () {
        $admin = userWithRole(Role::Admin);

        $this->actingAs($admin)->post("/app/talent/{$this->talent->ulid}/data-sensitif", [
            'ktp_file' => UploadedFile::fake()->create('ktp-lama.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $old = Attachment::sole();

        $this->actingAs($admin)->post("/app/talent/{$this->talent->ulid}/data-sensitif", [
            'ktp_file' => UploadedFile::fake()->image('ktp-baru.jpg'),
        ])->assertSessionHasNoErrors();
        $new = Attachment::sole();

        expect($new->id)->not->toBe($old->id)
            ->and($new->is_sensitive)->toBeTrue()
            ->and($new->original_name)->toBe('ktp-baru.jpg')
            ->and($new->path)->toBe("talent/{$this->talent->ulid}/{$new->ulid}.jpg");

        Storage::disk('local')->assertExists($new->path);
        Storage::disk('local')->assertMissing($old->path);
    });

    test('format dan ukuran file divalidasi', function (UploadedFile $file) {
        $this->actingAs(userWithRole(Role::Admin))
            ->post("/app/talent/{$this->talent->ulid}/data-sensitif", ['ktp_file' => $file])
            ->assertSessionHasErrors('ktp_file');
    })->with([
        'format lain' => fn () => UploadedFile::fake()->create('ktp.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        'lebih dari 5 MB' => fn () => UploadedFile::fake()->create('ktp.pdf', 5121, 'application/pdf'),
    ]);

    test('metadata EXIF dihapus dari foto', function () {
        $path = tempnam(sys_get_temp_dir(), 'exif').'.jpg';
        // JPEG minimal dengan segmen APP1 "Exif" palsu berisi penanda yang mudah dicari.
        $image = imagecreatetruecolor(10, 10);
        ob_start();
        imagejpeg($image);
        $jpeg = (string) ob_get_clean();
        $exif = "\xFF\xE1".pack('n', 2 + strlen("Exif\0\0GPS-RAHASIA")).("Exif\0\0GPS-RAHASIA");
        file_put_contents($path, substr($jpeg, 0, 2).$exif.substr($jpeg, 2));

        $this->actingAs(userWithRole(Role::Admin))->post("/app/talent/{$this->talent->ulid}/data-sensitif", [
            'ktp_file' => new UploadedFile($path, 'ktp.jpg', 'image/jpeg', null, true),
        ])->assertSessionHasNoErrors();

        expect(Storage::disk('local')->get(Attachment::sole()->path))->not->toContain('GPS-RAHASIA');
    });

    test('unduh dokumen sensitif hanya untuk Admin/Finance dan tercatat di log', function () {
        $admin = userWithRole(Role::Admin);
        $this->actingAs($admin)->post("/app/talent/{$this->talent->ulid}/data-sensitif", [
            'npwp_file' => UploadedFile::fake()->create('npwp.pdf', 50, 'application/pdf'),
        ]);
        $file = Attachment::sole();
        $url = "/app/talent/{$this->talent->ulid}/dokumen/{$file->ulid}";

        $this->actingAs(userWithRole(Role::Management))->get($url)->assertForbidden();
        $this->actingAs(userWithRole(Role::Superadmin))->get($url)->assertForbidden();

        $this->actingAs(userWithRole(Role::Finance))->get($url)->assertOk()->assertDownload('npwp.pdf');

        expect(Activity::query()->where('event', 'document_downloaded')->count())->toBe(1);
    });

    test('dokumen talent lain tidak dapat diunduh lewat URL talent ini', function () {
        $admin = userWithRole(Role::Admin);
        $other = Talent::factory()->create();
        $this->actingAs($admin)->post("/app/talent/{$other->ulid}/data-sensitif", [
            'ktp_file' => UploadedFile::fake()->create('ktp.pdf', 50, 'application/pdf'),
        ]);
        $file = Attachment::sole();

        $this->actingAs($admin)->get("/app/talent/{$this->talent->ulid}/dokumen/{$file->ulid}")->assertNotFound();
    });
});
