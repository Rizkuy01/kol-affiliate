<?php

namespace App\Domain\Content\Actions;

use App\Domain\ActivityLog\ActivityRecorder;
use App\Domain\Collaboration\Models\Collaboration;
use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Membuat atau mengubah deliverable konten (FR-CNT-01, FR-CNT-04).
 *
 * - Jumlah > 1 membuat N deliverable terpisah dengan judul bernomor ("Reels #1", "Reels #2", ...).
 * - Link konten dan tanggal tayang hanya dapat diubah langsung untuk konten yang sudah Tayang
 *   (koreksi link); menayangkan konten dilakukan lewat ubah status.
 */
class SaveDeliverable
{
    public const MAX_QUANTITY = 20;

    public function __construct(private readonly ActivityRecorder $recorder) {}

    /**
     * @param  array{platform_id: int, content_format_id: int, title: string, brief?: string|null, deadline: string, quantity?: int, draft_url?: string|null}  $data
     * @return list<Deliverable>
     */
    public function create(Collaboration $collaboration, array $data, ?User $user): array
    {
        $quantity = max(1, min(self::MAX_QUANTITY, (int) ($data['quantity'] ?? 1)));
        $title = trim($data['title']);

        return DB::transaction(function () use ($collaboration, $data, $user, $quantity, $title) {
            $now = CarbonImmutable::now();
            $created = [];

            for ($i = 1; $i <= $quantity; $i++) {
                $deliverable = new Deliverable([
                    'platform_id' => $data['platform_id'],
                    'content_format_id' => $data['content_format_id'],
                    'title' => $quantity > 1 ? "{$title} #{$i}" : $title,
                    'brief' => self::clean($data['brief'] ?? null),
                    'deadline' => $data['deadline'],
                    'draft_url' => self::clean($data['draft_url'] ?? null),
                ]);
                $deliverable->status = DeliverableStatus::NotStarted;
                $deliverable->last_status_changed_at = $now;
                $deliverable->created_by = $user?->id;
                $deliverable->collaboration()->associate($collaboration);
                $deliverable->save();

                $deliverable->statusHistories()->create([
                    'from_status' => null,
                    'to_status' => DeliverableStatus::NotStarted,
                    'note' => 'Konten dibuat',
                    'changed_by' => $user?->id,
                    'changed_at' => $now,
                ]);

                $created[] = $deliverable;
            }

            $names = $quantity > 1 ? "{$quantity} konten {$title}" : "Konten {$title}";
            $this->recorder->action($collaboration, 'deliverables_created', "{$names} ditambahkan");

            return $created;
        });
    }

    /**
     * @param  array{platform_id: int, content_format_id: int, title: string, brief?: string|null, deadline: string, draft_url?: string|null, content_url?: string|null, published_at?: string|null}  $data
     */
    public function update(Deliverable $deliverable, array $data): Deliverable
    {
        $deliverable->fill([
            'platform_id' => $data['platform_id'],
            'content_format_id' => $data['content_format_id'],
            'title' => trim($data['title']),
            'brief' => self::clean($data['brief'] ?? null),
            'deadline' => $data['deadline'],
            'draft_url' => self::clean($data['draft_url'] ?? null),
        ]);

        // Deadline berubah: pengingat mendekati deadline/terlambat (N-06/N-07) berlaku lagi.
        if ($deliverable->isDirty('deadline')) {
            $deliverable->due_soon_notified_at = null;
            $deliverable->overdue_notified_at = null;
        }

        if ($deliverable->status === DeliverableStatus::Published) {
            $url = self::clean($data['content_url'] ?? null);
            $publishedAt = $data['published_at'] ?? null;

            if ($url === null) {
                throw ValidationException::withMessages(['content_url' => 'Link konten wajib diisi untuk konten yang sudah tayang.']);
            }
            if (empty($publishedAt)) {
                throw ValidationException::withMessages(['published_at' => 'Tanggal tayang wajib diisi untuk konten yang sudah tayang.']);
            }

            $deliverable->content_url = $url;
            $deliverable->published_at = CarbonImmutable::parse($publishedAt);
        }

        $deliverable->save();

        return $deliverable;
    }

    public static function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
