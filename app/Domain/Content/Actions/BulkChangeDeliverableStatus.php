<?php

namespace App\Domain\Content\Actions;

use App\Domain\Content\Enums\DeliverableStatus;
use App\Domain\Content\Models\Deliverable;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah status banyak konten sekaligus dari daftar Konten.
 *
 * Setiap konten diproses sendiri-sendiri lewat ChangeDeliverableStatus (aturan, riwayat, dan
 * log aktivitas sama dengan ubah status satuan). Konten yang tidak lolos dilewati beserta alasannya.
 */
class BulkChangeDeliverableStatus
{
    public function __construct(private readonly ChangeDeliverableStatus $change) {}

    /**
     * @param  Collection<int, Deliverable>  $deliverables
     * @param  array{note?: string|null, published_at?: string|null}  $data
     * @param  array<string, string|null>  $urls  Link draft/konten per ulid deliverable.
     * @return array{changed: list<string>, skipped: list<array{reference_no: string, reason: string}>}
     */
    public function handle(Collection $deliverables, DeliverableStatus $to, array $data, array $urls, User $user): array
    {
        $changed = [];
        $skipped = [];

        foreach ($deliverables as $deliverable) {
            $name = self::name($deliverable);

            if (Gate::forUser($user)->denies('changeStatus', $deliverable)) {
                $skipped[] = ['reference_no' => $name, 'reason' => 'Tidak dapat diubah (kerja sama sudah dihapus).'];

                continue;
            }

            if ($deliverable->status === $to) {
                $skipped[] = ['reference_no' => $name, 'reason' => "Statusnya sudah {$to->label()}."];

                continue;
            }

            $url = $urls[$deliverable->ulid] ?? null;

            try {
                $this->change->handle($deliverable, $to, [
                    ...$data,
                    'draft_url' => $to === DeliverableStatus::InReview ? $url : null,
                    'content_url' => $to === DeliverableStatus::Published ? $url : null,
                ], $user);
                $changed[] = $name;
            } catch (ValidationException $e) {
                $skipped[] = ['reference_no' => $name, 'reason' => collect($e->errors())->flatten()->first()];
            }
        }

        return ['changed' => $changed, 'skipped' => $skipped];
    }

    /** Nama singkat di hasil: judul dan talent, karena konten tidak punya nomor referensi. */
    public static function name(Deliverable $deliverable): string
    {
        return "{$deliverable->title} · {$deliverable->collaboration->talent->name}";
    }
}
