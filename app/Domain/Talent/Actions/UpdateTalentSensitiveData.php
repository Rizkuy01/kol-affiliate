<?php

namespace App\Domain\Talent\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Shared\Actions\StoreAttachment;
use App\Domain\Shared\Enums\DocumentCategory;
use App\Domain\Shared\Models\Attachment;
use App\Domain\Talent\Models\Talent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * FR-TAL-03: NPWP, rekening, dan file KTP/NPWP. Nilainya terenkripsi dan
 * tidak pernah masuk activity log; log hanya mencatat kelompok yang berubah.
 */
class UpdateTalentSensitiveData
{
    public function __construct(
        private readonly StoreAttachment $attachments,
        private readonly ActivityRecorder $recorder,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|null>  $files  Kunci: nilai DocumentCategory (ktp, npwp).
     */
    public function handle(Talent $talent, array $data, array $files, User $user): void
    {
        DB::transaction(function () use ($talent, $data, $files, $user) {
            $talent->fill(Arr::only($data, Talent::SENSITIVE_ATTRIBUTES))->save();

            foreach ([DocumentCategory::Ktp, DocumentCategory::Npwp] as $category) {
                $file = $files[$category->value] ?? null;

                if (! $file instanceof UploadedFile) {
                    continue;
                }

                // Hanya file terbaru yang disimpan; file lama dihapus setelah yang baru
                // tersimpan (prinsip minimisasi data).
                $previous = $talent->attachments()->where('category', $category)->get();

                $this->attachments->handle($talent, 'talent', $file, $category, $user);

                $previous->each(fn (Attachment $old) => $this->attachments->delete($old));
                $this->recorder->action($talent, 'document_uploaded', "Dokumen {$category->label()} diunggah");
            }
        });
    }
}
