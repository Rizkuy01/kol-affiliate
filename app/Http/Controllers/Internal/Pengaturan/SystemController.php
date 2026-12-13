<?php

namespace App\Http\Controllers\Internal\Pengaturan;

use App\Domain\Setting\Actions\UpdateSettings;
use App\Domain\Setting\Enums\SettingKey;
use App\Domain\Setting\Models\Setting;
use App\Domain\Setting\Models\SystemError;
use App\Domain\Setting\QueueMonitor;
use App\Domain\Setting\Settings;
use App\Domain\Shared\Support\PerPage;
use App\Http\Controllers\Controller;
use App\Http\Resources\Internal\ActivityResource;
use Illuminate\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

/**
 * Pengaturan → Sistem: ambang batas (FR-SET-03, diubah `settings.manage`) serta status
 * antrean, job gagal, dan error aplikasi (FR-SET-04, dilihat `system.jobs.view`).
 */
class SystemController extends Controller
{
    private const HISTORY_LIMIT = 20;

    private const ERROR_LIMIT = 50;

    public function index(Request $request, Settings $settings, QueueMonitor $queue): Response
    {
        $user = $request->user();
        $canViewJobs = $user->can('system.jobs.view');
        $selected = $canViewJobs && $request->filled('job') ? $queue->find((string) $request->query('job')) : null;
        $selectedError = $canViewJobs && $request->filled('error')
            ? SystemError::query()->with(['user', 'resolver'])->find($request->integer('error'))
            : null;

        return Inertia::render('internal/pengaturan/sistem', [
            'settings' => array_map(fn (SettingKey $key) => [
                'key' => $key->value,
                'label' => $key->label(),
                'description' => $key->description(),
                'unit' => $key->unit(),
                'default' => $key->default(),
                'min' => $key->min(),
                'max' => $key->max(),
                'value' => $settings->get($key),
            ], SettingKey::cases()),
            'canManageSettings' => $user->can('settings.manage'),
            'activities' => ActivityResource::collection(
                Activity::query()
                    ->where('subject_type', (new Setting)->getMorphClass())
                    ->with('causer')
                    ->latest('id')
                    ->limit(self::HISTORY_LIMIT)
                    ->get(),
            )->resolve($request),
            'queue' => $canViewJobs ? $queue->summary() : null,
            'failedJobs' => $canViewJobs ? $queue->failed(PerPage::from($request)) : null,
            'selectedJob' => $selected,
            'errors' => $canViewJobs ? SystemError::query()->unresolved()->latest('last_seen_at')->limit(self::ERROR_LIMIT)->get()
                ->map(fn (SystemError $e) => $this->presentError($e))->all() : null,
            'resolvedErrors' => $canViewJobs ? SystemError::query()->whereNotNull('resolved_at')->count() : null,
            'selectedError' => $selectedError ? $this->presentError($selectedError, detail: true) : null,
            'system' => $canViewJobs ? [
                'environment' => app()->environment(),
                'debug' => (bool) config('app.debug'),
                'timezone' => (string) config('app.timezone'),
                'mailer' => (string) config('mail.default'),
                'php' => PHP_VERSION,
                'laravel' => Application::VERSION,
            ] : null,
            'staleMinutes' => QueueMonitor::STALE_MINUTES,
        ]);
    }

    /** Menandai error sudah ditangani; bila muncul lagi, error dibuka kembali dan pemantau diberi tahu. */
    public function resolveError(Request $request, SystemError $error): RedirectResponse
    {
        if ($error->resolved_at === null) {
            $error->forceFill(['resolved_at' => now(), 'resolved_by' => $request->user()->id])->save();
        }

        return to_route('internal.pengaturan.sistem')->with('success', "{$error->reference()} ditandai selesai.");
    }

    /**
     * @return array<string, mixed>
     */
    private function presentError(SystemError $error, bool $detail = false): array
    {
        return [
            'id' => $error->id,
            'reference' => $error->reference(),
            'exception' => $error->exception,
            'name' => class_basename($error->exception),
            'message' => $detail ? $error->message : Str::limit($error->message, 240),
            'location' => "{$error->file}:{$error->line}",
            'method' => $error->method,
            'url' => $error->url,
            'occurrences' => $error->occurrences,
            'first_seen_at' => $error->first_seen_at->toIso8601String(),
            'last_seen_at' => $error->last_seen_at->toIso8601String(),
            'resolved_at' => $error->resolved_at?->toIso8601String(),
            'user' => $detail ? $error->user?->name : null,
            'resolver' => $detail ? $error->resolver?->name : null,
            'trace' => $detail ? $error->trace : null,
        ];
    }

    public function update(Request $request, UpdateSettings $action): RedirectResponse
    {
        $rules = [];
        $attributes = [];

        foreach (SettingKey::cases() as $key) {
            $rules[$key->value] = ['required', 'integer', "min:{$key->min()}", "max:{$key->max()}"];
            $attributes[$key->value] = $key->label();
        }

        $values = $request->validate($rules, [], $attributes);
        $changed = $action->handle(array_map('intval', $values), $request->user());

        return back()->with('success', $changed === 0 ? 'Tidak ada perubahan ambang batas.' : 'Ambang batas disimpan.');
    }
}
