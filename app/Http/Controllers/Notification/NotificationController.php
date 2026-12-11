<?php

namespace App\Http\Controllers\Notification;

use App\Domain\Shared\Support\PerPage;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Notifikasi milik pengguna yang login (FR-NTF-01..03), dipakai Area Internal dan Portal
 * Talent. Setiap query dibatasi pada notifikasi pengguna sendiri.
 */
class NotificationController extends Controller
{
    /** Jumlah notifikasi di dropdown lonceng. */
    public const DROPDOWN_LIMIT = 8;

    public function index(Request $request): Response
    {
        $user = $this->user($request);
        $unreadOnly = $request->query('status') === 'belum';

        $notifications = $user->notifications()
            ->when($unreadOnly, fn ($q) => $q->whereNull('read_at'))
            ->latest()
            ->paginate(PerPage::from($request))
            ->withQueryString()
            ->through(fn (DatabaseNotification $n) => $this->present($request, $n));

        return Inertia::render($this->area($request).'/notifikasi', [
            'notifications' => $notifications,
            'filters' => ['status' => $unreadOnly ? 'belum' : ''],
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    /** Dipanggil lonceng: saat dibuka dan polling 60 detik (FR-NTF-02). */
    public function summary(Request $request): JsonResponse
    {
        $user = $this->user($request);

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->latest()->limit(self::DROPDOWN_LIMIT)->get()
                ->map(fn (DatabaseNotification $n) => $this->present($request, $n))->values(),
        ]);
    }

    /** Membuka notifikasi: tandai dibaca lalu menuju halaman terkait (FR-NTF-03). */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = $this->find($request, $notification);
        $item->markAsRead();

        $url = $item->data['url'] ?? null;
        // Hanya path internal aplikasi yang diikuti.
        $safe = is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//');

        return redirect($safe ? $url : route($this->area($request).'.notifikasi.index'));
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $this->find($request, $notification)->markAsRead();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->user($request)->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    /**
     * @return array{id: string, code: string, title: string, body: string, href: string, has_link: bool, read_at: string|null, created_at: string|null}
     */
    private function present(Request $request, DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'code' => $notification->type,
            'title' => (string) ($notification->data['title'] ?? 'Notifikasi'),
            'body' => (string) ($notification->data['body'] ?? ''),
            'href' => route($this->area($request).'.notifikasi.buka', $notification->id),
            'has_link' => ! empty($notification->data['url']),
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }

    private function find(Request $request, string $id): DatabaseNotification
    {
        /** @var DatabaseNotification */
        return $this->user($request)->notifications()->whereKey($id)->firstOrFail();
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }

    private function area(Request $request): string
    {
        return $request->routeIs('portal.*') ? 'portal' : 'internal';
    }
}
