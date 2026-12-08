<?php

namespace App\Http\Controllers\Internal\Collaboration;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Shared\Actions\StoreAttachment;
use App\Domain\Shared\Enums\DocumentCategory;
use App\Domain\Shared\Models\Attachment;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Dokumen kesepakatan collaboration (FR-COL-05). File disimpan di disk privat
 * dan hanya dapat diunduh lewat route yang diotorisasi.
 */
class DocumentController extends Controller
{
    /** Kategori yang dapat diunggah di tab Dokumen. */
    private const CATEGORIES = [DocumentCategory::Contract, DocumentCategory::Other];

    public function store(Request $request, Collaboration $collaboration, StoreAttachment $store, ActivityRecorder $recorder): RedirectResponse
    {
        Gate::authorize('manageDocuments', $collaboration);

        $data = $request->validate([
            'category' => ['required', Rule::in(array_map(fn (DocumentCategory $c) => $c->value, self::CATEGORIES))],
            'file' => ['required', ...StoreAttachment::RULES],
        ], [], ['category' => 'jenis dokumen', 'file' => 'file']);

        $category = DocumentCategory::from($data['category']);
        $attachment = $store->handle($collaboration, 'collaboration', $data['file'], $category, $request->user());

        $recorder->action($collaboration, 'document_uploaded', "Dokumen {$category->label()} diunggah", [
            'file' => $attachment->original_name,
        ]);

        return back()->with('success', 'Dokumen diunggah.');
    }

    public function download(Collaboration $collaboration, string $attachment, ActivityRecorder $recorder): StreamedResponse
    {
        Gate::authorize('view', $collaboration);

        $file = $this->find($collaboration, $attachment);

        abort_unless(Storage::disk($file->disk)->exists($file->path), 404);

        if ($file->is_sensitive) {
            $recorder->action($collaboration, 'document_downloaded', "Dokumen {$file->category->label()} diunduh", [
                'file' => $file->original_name,
            ]);
        }

        return Storage::disk($file->disk)->download($file->path, $file->original_name);
    }

    public function destroy(Collaboration $collaboration, string $attachment, StoreAttachment $store, ActivityRecorder $recorder): RedirectResponse
    {
        Gate::authorize('manageDocuments', $collaboration);

        $file = $this->find($collaboration, $attachment);
        $store->delete($file);

        $recorder->action($collaboration, 'document_deleted', "Dokumen {$file->category->label()} dihapus", [
            'file' => $file->original_name,
        ]);

        return back()->with('success', 'Dokumen dihapus.');
    }

    private function find(Collaboration $collaboration, string $ulid): Attachment
    {
        return $collaboration->attachments()->where('ulid', $ulid)->firstOrFail();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function categoryOptions(): array
    {
        return array_map(fn (DocumentCategory $c) => ['value' => $c->value, 'label' => $c->label()], self::CATEGORIES);
    }
}
