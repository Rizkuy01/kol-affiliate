<?php

namespace App\Http\Controllers\Internal\Pengaturan;

use App\Domain\Setting\Actions\UpdateSettings;
use App\Domain\Setting\Enums\SettingKey;
use App\Domain\Setting\Models\Setting;
use App\Domain\Setting\QueueMonitor;
use App\Domain\Setting\Settings;
use App\Domain\Shared\Support\PerPage;
use App\Http\Controllers\Controller;
use App\Http\Resources\Internal\ActivityResource;
use Illuminate\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

/**
 * Pengaturan → Sistem: ambang batas (FR-SET-03, diubah `settings.manage`) serta status
 * antrean dan job gagal (FR-SET-04, dilihat `system.jobs.view`).
 */
class SystemController extends Controller
{
    private const HISTORY_LIMIT = 20;

    public function index(Request $request, Settings $settings, QueueMonitor $queue): Response
    {
        $user = $request->user();
        $canViewJobs = $user->can('system.jobs.view');
        $selected = $canViewJobs && $request->filled('job') ? $queue->find((string) $request->query('job')) : null;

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
