<?php

namespace App\Domain\Shared\Actions;

use App\Domain\Shared\Enums\DocumentCategory;
use App\Domain\Shared\Models\Attachment;
use App\Models\User;
use GdImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyimpan lampiran ke disk privat (SRS §3.8, §6.4):
 * path `{jenis-entitas}/{ulid-entitas}/{ulid-file}.{ext}`, nama asli hanya di database,
 * dan metadata EXIF (termasuk lokasi GPS) dihapus dari gambar.
 */
class StoreAttachment
{
    public const DISK = 'local';

    /** Aturan validasi unggahan (SRS §6.4): PDF/JPG/PNG, maksimal 5 MB, ekstensi dan MIME diperiksa. */
    public const RULES = ['file', 'max:5120', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png'];

    /**
     * @param  Model&object{ulid: string}  $owner
     */
    public function handle(Model $owner, string $folder, UploadedFile $file, DocumentCategory $category, ?User $uploader): Attachment
    {
        $ulid = (string) Str::ulid();
        $mime = (string) $file->getMimeType();
        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => 'pdf',
        };

        $path = "{$folder}/{$owner->ulid}/{$ulid}.{$extension}";
        $contents = str_starts_with($mime, 'image/')
            ? $this->stripImageMetadata($file->getRealPath(), $mime)
            : file_get_contents($file->getRealPath());

        Storage::disk(self::DISK)->put($path, $contents);

        $attachment = new Attachment([
            'category' => $category,
            'is_sensitive' => $category->isSensitive(),
            'disk' => self::DISK,
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime_type' => $mime,
            'size_bytes' => strlen((string) $contents),
            'uploaded_by' => $uploader?->id,
        ]);
        // ULID yang sama dipakai di path file, jadi diisi sendiri (bukan dibuat HasUlids).
        $attachment->ulid = $ulid;
        $attachment->attachable()->associate($owner);
        $attachment->save();

        return $attachment;
    }

    public function delete(Attachment $attachment): void
    {
        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();
    }

    /**
     * Encode ulang gambar dengan GD: hasilnya tidak membawa EXIF. Orientasi kamera
     * diterapkan lebih dulu agar foto KTP tidak terbalik setelah EXIF hilang.
     */
    private function stripImageMetadata(string $path, string $mime): string
    {
        $image = $mime === 'image/png' ? @imagecreatefrompng($path) : @imagecreatefromjpeg($path);

        if (! $image instanceof GdImage) {
            // File rusak tidak boleh disimpan apa adanya beserta metadatanya.
            throw new \RuntimeException('Gambar tidak dapat dibaca.');
        }

        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
            $angle = match ($orientation) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };
            if ($angle !== 0) {
                $rotated = imagerotate($image, $angle, 0);
                if ($rotated instanceof GdImage) {
                    $image = $rotated;
                }
            }
        }

        ob_start();
        if ($mime === 'image/png') {
            imagesavealpha($image, true);
            imagepng($image, null, 6);
        } else {
            imagejpeg($image, null, 90);
        }

        return (string) ob_get_clean();
    }
}
