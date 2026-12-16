<?php

namespace App\Providers;

use App\Domain\ActivityLog\Listeners\LogAuthenticationEvents;
use App\Domain\Campaign\Models\Campaign;
use App\Domain\Campaign\Policies\CampaignPolicy;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Collaboration\Policies\CollaborationPolicy;
use App\Domain\Content\Models\Deliverable;
use App\Domain\Content\Policies\DeliverablePolicy;
use App\Domain\Payment\Models\PaymentRequest;
use App\Domain\Payment\Policies\PaymentRequestPolicy;
use App\Domain\Product\Models\Product;
use App\Domain\Product\Policies\ProductPolicy;
use App\Domain\Setting\Actions\AlertFailedJob;
use App\Domain\Setting\ErrorRecorder;
use App\Domain\Setting\Settings;
use App\Domain\Shipment\Models\Shipment;
use App\Domain\Shipment\Policies\ShipmentPolicy;
use App\Domain\Talent\Models\Talent;
use App\Domain\Talent\Policies\TalentPolicy;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\CleanupHasFailed;
use Spatie\Backup\Events\UnhealthyBackupWasFound;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Ambang batas diingat per request/job; queue worker membaca ulang setiap job.
        $this->app->scoped(Settings::class);
    }

    /**
     * Bootstrap any application services.
     *
     * Catatan: jangan menambahkan Gate::before yang meloloskan Superadmin.
     * Superadmin tidak boleh melihat rekening/NPWP (SRS §3.5, BRL-17).
     */
    public function boot(): void
    {
        // NFR-SEC-01: URL yang dibuat aplikasi (tautan email, redirect) memakai https bila APP_URL https.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Pemantauan antrean (Pengaturan → Sistem): error di tengah job tidak memicu peringatan
        // sendiri; peringatan dikirim sekali saat job benar-benar gagal (N-17).
        Queue::before(fn () => ErrorRecorder::$inQueueJob = true);
        Queue::looping(fn () => ErrorRecorder::$inQueueJob = false);
        Queue::failing(fn (JobFailed $event) => app(AlertFailedJob::class)->handle($event));

        // Backup (NFR-AVL-03): kegagalan dicatat ke Pengaturan → Sistem seperti error aplikasi lain.
        Event::listen(BackupHasFailed::class, fn (BackupHasFailed $e) => report(new RuntimeException('Backup gagal'.($e->diskName ? " di disk {$e->diskName}" : '').': '.$e->exception->getMessage(), 0, $e->exception)));
        Event::listen(CleanupHasFailed::class, fn (CleanupHasFailed $e) => report(new RuntimeException('Pembersihan backup gagal: '.$e->exception->getMessage(), 0, $e->exception)));
        Event::listen(UnhealthyBackupWasFound::class, fn (UnhealthyBackupWasFound $e) => report(new RuntimeException("Backup di disk {$e->diskName} tidak sehat: ".$e->failureMessages->pluck('message')->implode('; '))));

        // FR-AUTH-05: minimal 10 karakter, mengandung huruf dan angka.
        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        Event::subscribe(LogAuthenticationEvents::class);

        // Model berada di app/Domain, jadi policy didaftarkan eksplisit.
        Gate::policy(Talent::class, TalentPolicy::class);
        Gate::policy(Campaign::class, CampaignPolicy::class);
        Gate::policy(Collaboration::class, CollaborationPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Shipment::class, ShipmentPolicy::class);
        Gate::policy(Deliverable::class, DeliverablePolicy::class);
        Gate::policy(PaymentRequest::class, PaymentRequestPolicy::class);
    }
}
