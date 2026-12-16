<?php

namespace App\Services;

use App\Enums\MachineStatus;
use App\Enums\NotificationType;
use App\Enums\ProduksiStatus;
use App\Models\Mesin;
use App\Models\ProduksiLog;
use App\Models\TargetProduksi;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProductionService
{
    public function __construct(
        private ActivityLogger $activityLogger,
        private NotificationService $notificationService,
    ) {}

    /**
     * Catat hasil produksi baru.
     *
     * Target dihubungkan otomatis bila ada target untuk kombinasi mesin, produk, shift, dan tanggal yang sama.
     * Mesin berstatus IDLE otomatis berubah menjadi RUNNING.
     *
     * @param  array{mesin_id: int, product_id: int, shift_id: int, production_date: string, good_quantity: int, reject_quantity: int, total_quantity?: int|null, target_id?: int|null, notes?: string|null}  $data
     */
    public function create(User $operator, array $data): ProduksiLog
    {
        $good = (int) $data['good_quantity'];
        $reject = (int) $data['reject_quantity'];
        $total = isset($data['total_quantity']) ? (int) $data['total_quantity'] : $good + $reject;

        $produksi = DB::transaction(function () use ($operator, $data, $good, $reject, $total): ProduksiLog {
            $mesin = Mesin::query()->lockForUpdate()->findOrFail($data['mesin_id']);

            $targetId = $data['target_id'] ?? TargetProduksi::query()
                ->where('mesin_id', $data['mesin_id'])
                ->where('product_id', $data['product_id'])
                ->where('shift_id', $data['shift_id'])
                ->whereDate('target_date', $data['production_date'])
                ->value('id');

            $produksi = ProduksiLog::create([
                'mesin_id' => $data['mesin_id'],
                'product_id' => $data['product_id'],
                'shift_id' => $data['shift_id'],
                'user_id' => $operator->id,
                'target_id' => $targetId,
                'production_date' => $data['production_date'],
                'good_quantity' => $good,
                'reject_quantity' => $reject,
                'total_quantity' => $total,
                'notes' => filled($data['notes'] ?? null) ? $data['notes'] : null,
                'status' => ProduksiStatus::Pending,
            ]);

            if ($mesin->status === MachineStatus::Idle) {
                $mesin->update(['status' => MachineStatus::Running]);
            }

            $this->activityLogger->log($operator, 'CREATE', 'PRODUKSI', [
                'produksi_id' => $produksi->id,
                'total_quantity' => $total,
                'good_quantity' => $good,
            ]);

            return $produksi;
        });

        if ($produksi->target_id !== null) {
            $target = TargetProduksi::find($produksi->target_id);

            if ($target !== null) {
                $currentGood = (int) $target->produksiLogs()->sum('good_quantity');
                $this->notificationService->notifyTargetAchievement($target, $currentGood - $good, $currentGood);
            }
        }

        return $produksi->load(['mesin', 'product', 'shift']);
    }

    /**
     * Verifikasi atau tolak catatan produksi oleh supervisor/admin, lalu beri tahu operatornya.
     */
    public function verify(ProduksiLog $produksi, User $supervisor, ProduksiStatus $status, ?string $notes = null): ProduksiLog
    {
        $produksi->update([
            'status' => $status,
            'verified_by' => $supervisor->id,
            'verified_at' => now(),
            'notes' => filled($notes)
                ? ($produksi->notes ? $produksi->notes.' | ' : '')."Verification note: {$notes}"
                : $produksi->notes,
        ]);

        $this->activityLogger->log($supervisor, 'VERIFY', 'PRODUKSI', [
            'produksi_id' => $produksi->id,
            'status' => $status->value,
            'notes' => $notes,
        ]);

        $this->notificationService->create(
            "Status Produksi Diperbarui: {$status->value}",
            "Catatan produksi #{$produksi->id} Anda telah diverifikasi dengan status {$status->value}.",
            $status === ProduksiStatus::Verified ? NotificationType::Info : NotificationType::Warning,
            $produksi->operator,
        );

        return $produksi;
    }
}
