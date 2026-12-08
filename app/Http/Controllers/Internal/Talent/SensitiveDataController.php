<?php

namespace App\Http\Controllers\Internal\Talent;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Shared\Models\Attachment;
use App\Domain\Talent\Actions\UpdateTalentSensitiveData;
use App\Domain\Talent\Models\Talent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Internal\TalentSensitiveDataRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Data Sensitif talent dan unduhan KTP/NPWP (FR-TAL-03, SRS §3.8).
 */
class SensitiveDataController extends Controller
{
    public function update(TalentSensitiveDataRequest $request, Talent $talent, UpdateTalentSensitiveData $action): RedirectResponse
    {
        Gate::authorize('updateSensitive', $talent);

        $action->handle(
            $talent,
            Arr::only($request->validated(), Talent::SENSITIVE_ATTRIBUTES),
            ['ktp' => $request->file('ktp_file'), 'npwp' => $request->file('npwp_file')],
            $request->user(),
        );

        return back()->with('success', 'Data sensitif disimpan.');
    }

    /**
     * File hanya diunduh lewat sini setelah Policy diperiksa; unduhan dokumen
     * sensitif dicatat di activity log (FR-LOG-01).
     */
    public function download(Talent $talent, Attachment $attachment, ActivityRecorder $recorder): StreamedResponse
    {
        abort_unless($attachment->attachable_type === $talent->getMorphClass() && $attachment->attachable_id === $talent->id, 404);

        Gate::authorize($attachment->is_sensitive ? 'viewSensitive' : 'view', $talent);

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        if ($attachment->is_sensitive) {
            $recorder->action($talent, 'document_downloaded', "Dokumen {$attachment->category->label()} diunduh");
        }

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }
}
