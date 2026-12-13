<?php

namespace App\Domain\Product\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Models\ProductImage;
use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Unggah, urutkan, dan hapus gambar produk.
 *
 * Gambar disimpan di disk publik pada `products/{ulid-produk}/{ulid-gambar}.{ext}`,
 * di-encode ulang tanpa metadata EXIF (termasuk lokasi GPS), dan diperkecil bila
 * sisi terpanjangnya melebihi MAX_DIMENSION.
 */
class ManageProductImages
{
    public const DISK = 'public';

    public const MAX_IMAGES = 10;

    public const MAX_DIMENSION = 2000;

    /** Aturan validasi tiap file: JPG/PNG/WebP, maksimal 5 MB. */
    public const RULES = ['file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp'];

    public function __construct(private ActivityRecorder $recorder) {}

    /**
     * @param  list<UploadedFile>  $files
     */
    public function upload(Product $product, array $files, ?User $uploader): void
    {
        if ($files === []) {
            return;
        }

        $existing = $product->images()->count();

        if ($existing + count($files) > self::MAX_IMAGES) {
            $remaining = max(0, self::MAX_IMAGES - $existing);

            throw ValidationException::withMessages([
                'images' => 'Maksimal '.self::MAX_IMAGES." gambar per produk. Sisa slot: {$remaining}.",
            ]);
        }

        $order = (int) $product->images()->max('sort_order');
        $names = [];

        foreach ($files as $file) {
            $mime = (string) $file->getMimeType();
            [$contents, $width, $height] = $this->encode($file->getRealPath(), $mime);
            $ulid = (string) Str::ulid();
            $extension = match ($mime) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            };
            $path = "products/{$product->ulid}/{$ulid}.{$extension}";

            Storage::disk(self::DISK)->put($path, $contents);

            $product->images()->create([
                'ulid' => $ulid,
                'disk' => self::DISK,
                'path' => $path,
                'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'mime_type' => $mime,
                'size_bytes' => strlen($contents),
                'width' => $width,
                'height' => $height,
                'sort_order' => ++$order,
                'uploaded_by' => $uploader?->id,
            ]);

            $names[] = $file->getClientOriginalName();
        }

        $this->recorder->action($product, 'image_uploaded', count($names) === 1 ? 'Gambar produk diunggah' : count($names).' gambar produk diunggah', [
            'file' => implode(', ', $names),
        ]);
    }

    /**
     * Simpan urutan baru. Gambar pertama menjadi gambar utama.
     *
     * @param  list<string>  $ulids
     */
    public function reorder(Product $product, array $ulids): void
    {
        $images = $product->images()->get()->keyBy('ulid');

        if (count($ulids) !== $images->count() || array_diff($ulids, $images->keys()->all()) !== []) {
            throw ValidationException::withMessages(['order' => 'Urutan gambar tidak sesuai. Muat ulang halaman lalu coba lagi.']);
        }

        $coverBefore = $images->sortBy('sort_order')->first()?->ulid;

        DB::transaction(function () use ($ulids, $images) {
            foreach ($ulids as $index => $ulid) {
                $images[$ulid]->update(['sort_order' => $index + 1]);
            }
        });

        if ($coverBefore !== $ulids[0]) {
            $this->recorder->action($product, 'image_cover_changed', 'Gambar utama produk diganti', [
                'file' => $images[$ulids[0]]->original_name,
            ]);
        }
    }

    public function delete(Product $product, ProductImage $image): void
    {
        Storage::disk($image->disk)->delete($image->path);
        $image->delete();

        $this->recorder->action($product, 'image_deleted', 'Gambar produk dihapus', ['file' => $image->original_name]);
    }

    /** Hapus seluruh file gambar saat produk dihapus. */
    public function deleteAll(Product $product): void
    {
        Storage::disk(self::DISK)->deleteDirectory("products/{$product->ulid}");
    }

    /**
     * Encode ulang dengan GD: tanpa EXIF, orientasi kamera diterapkan, dan diperkecil bila perlu.
     *
     * @return array{0: string, 1: int, 2: int}
     */
    private function encode(string $path, string $mime): array
    {
        $image = match ($mime) {
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => @imagecreatefromjpeg($path),
        };

        if (! $image instanceof GdImage) {
            throw ValidationException::withMessages(['images' => 'Salah satu gambar tidak dapat dibaca. Pastikan file tidak rusak.']);
        }

        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $angle = match ((int) (@exif_read_data($path)['Orientation'] ?? 1)) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };
            if ($angle !== 0 && ($rotated = imagerotate($image, $angle, 0)) instanceof GdImage) {
                $image = $rotated;
            }
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::MAX_DIMENSION / max($width, $height));

        if ($scale < 1) {
            $resized = imagescale($image, (int) round($width * $scale), (int) round($height * $scale), IMG_BICUBIC);
            if ($resized instanceof GdImage) {
                $image = $resized;
                $width = imagesx($image);
                $height = imagesy($image);
            }
        }

        ob_start();
        match ($mime) {
            'image/png' => (function () use ($image) {
                imagesavealpha($image, true);
                imagepng($image, null, 6);
            })(),
            'image/webp' => imagewebp($image, null, 85),
            default => imagejpeg($image, null, 88),
        };

        return [(string) ob_get_clean(), $width, $height];
    }
}
