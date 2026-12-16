<?php

namespace App\Services;

use App\Enums\GerekStage;
use App\Enums\MachineStatus;
use App\Enums\NotificationType;
use App\Enums\OpenStage;
use App\Enums\ProduksiStatus;
use App\Models\Mesin;
use App\Models\ProduksiLog;
use App\Models\ProsesJig;
use App\Models\ProsesOpen;
use App\Models\StokMasuk;
use App\Models\TargetProduksi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductionService
{
    public function __construct(
        private ActivityLogger $activityLogger,
        private NotificationService $notificationService,
    ) {}

    /**
     * Catat kedatangan stok stay baru.
     *
     * @param  array{product_id: int, received_date: string, quantity: int, notes?: string|null}  $data
     */
    public function recordStokMasuk(User $operator, array $data): StokMasuk
    {
        $quantity = (int) $data['quantity'];

        return DB::transaction(function () use ($operator, $data, $quantity): StokMasuk {
            $dateCode = now()->format('Ymd');
            $sequence = StokMasuk::query()->where('batch_code', 'like', "STK-{$dateCode}-%")->count() + 1;
            $batchCode = sprintf('STK-%s-%03d', $dateCode, $sequence);

            while (StokMasuk::query()->where('batch_code', $batchCode)->exists()) {
                $sequence++;
                $batchCode = sprintf('STK-%s-%03d', $dateCode, $sequence);
            }

            $stok = StokMasuk::create([
                'batch_code' => $batchCode,
                'product_id' => $data['product_id'],
                'user_id' => $operator->id,
                'received_date' => $data['received_date'],
                'quantity' => $quantity,
                'remaining_quantity' => $quantity,
                'notes' => filled($data['notes'] ?? null) ? $data['notes'] : null,
            ]);

            $this->activityLogger->log($operator, 'CREATE', 'STOK_MASUK', [
                'stok_masuk_id' => $stok->id,
                'batch_code' => $stok->batch_code,
                'quantity' => $quantity,
            ]);

            return $stok->load(['product', 'operator']);
        });
    }

    /**
     * Audit / koreksi catatan stok masuk oleh Admin atau Supervisor.
     *
     * @param  array{received_date: string, quantity: int, notes?: string|null, audit_notes?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function auditStokMasuk(StokMasuk $stokMasuk, User $auditor, array $data): StokMasuk
    {
        $newQuantity = (int) $data['quantity'];

        return DB::transaction(function () use ($stokMasuk, $auditor, $data, $newQuantity): StokMasuk {
            $stok = StokMasuk::query()->lockForUpdate()->findOrFail($stokMasuk->id);
            $used = max(0, $stok->quantity - $stok->remaining_quantity);

            if ($newQuantity < $used) {
                throw ValidationException::withMessages([
                    'quantity' => "Jumlah stok ({$newQuantity}) tidak boleh kurang dari yang sudah dipasang ke jig ({$used} pcs).",
                ]);
            }

            $oldQuantity = $stok->quantity;

            $stok->update([
                'received_date' => $data['received_date'],
                'quantity' => $newQuantity,
                'remaining_quantity' => $newQuantity - $used,
                'notes' => filled($data['notes'] ?? null) ? $data['notes'] : null,
                'audited_by' => $auditor->id,
                'audited_at' => now(),
                'audit_notes' => filled($data['audit_notes'] ?? null) ? $data['audit_notes'] : null,
            ]);

            $this->activityLogger->log($auditor, 'AUDIT', 'STOK_MASUK', [
                'stok_masuk_id' => $stok->id,
                'batch_code' => $stok->batch_code,
                'old_quantity' => $oldQuantity,
                'new_quantity' => $newQuantity,
            ]);

            return $stok->fresh(['product', 'operator', 'auditor']);
        });
    }

    /**
     * Pasang stay dari stok masuk ke dalam jig dan masukkan ke alur Mesin Gerek.
     *
     * @param  array{stok_masuk_id: int, mesin_id: int, stay_quantity: int, jig_code?: string|null, notes?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function pasangStayKeJig(User $operator, array $data): ProsesJig
    {
        $stayQty = (int) $data['stay_quantity'];

        return DB::transaction(function () use ($operator, $data, $stayQty): ProsesJig {
            $stok = StokMasuk::query()->lockForUpdate()->findOrFail($data['stok_masuk_id']);

            if ($stayQty > $stok->remaining_quantity) {
                throw ValidationException::withMessages([
                    'stay_quantity' => "Jumlah stay ({$stayQty}) melebihi sisa stok tersedia ({$stok->remaining_quantity}).",
                ]);
            }

            $mesin = Mesin::query()->lockForUpdate()->findOrFail($data['mesin_id']);

            $jigCode = filled($data['jig_code'] ?? null) ? trim((string) $data['jig_code']) : null;
            if ($jigCode === null) {
                $dateCode = now()->format('Ymd');
                $sequence = ProsesJig::query()->where('jig_code', 'like', "JIG-{$dateCode}-%")->count() + 1;
                $jigCode = sprintf('JIG-%s-%03d', $dateCode, $sequence);
                while (ProsesJig::query()->where('jig_code', $jigCode)->exists()) {
                    $sequence++;
                    $jigCode = sprintf('JIG-%s-%03d', $dateCode, $sequence);
                }
            }

            $stok->decrement('remaining_quantity', $stayQty);

            $jig = ProsesJig::create([
                'jig_code' => $jigCode,
                'stok_masuk_id' => $stok->id,
                'product_id' => $stok->product_id,
                'mesin_id' => $mesin->id,
                'user_id' => $operator->id,
                'stay_quantity' => $stayQty,
                'stage' => GerekStage::PasangJig,
                'notes' => filled($data['notes'] ?? null) ? $data['notes'] : null,
            ]);

            if ($mesin->status === MachineStatus::Idle) {
                $mesin->update(['status' => MachineStatus::Running]);
            }

            $this->activityLogger->log($operator, 'CREATE', 'PROSES_JIG', [
                'proses_jig_id' => $jig->id,
                'jig_code' => $jig->jig_code,
                'stay_quantity' => $stayQty,
                'stage' => GerekStage::PasangJig->value,
            ]);

            return $jig->load(['stokMasuk', 'product', 'mesin']);
        });
    }

    /**
     * Majukan tahap jig di Mesin Gerek (Pasang Jig -> ACL 5 Menit -> Bilas 1 -> Air Plating -> Bilas 2 -> Masuk Cat -> Siap Open).
     *
     * @throws ValidationException
     */
    public function advanceGerekStage(ProsesJig $jig, User $operator): ProsesJig
    {
        $nextStage = $jig->stage->nextGerekStage();

        if ($nextStage === null) {
            throw ValidationException::withMessages([
                'stage' => 'Jig ini sudah menyelesaikan seluruh tahap di Mesin Gerek.',
            ]);
        }

        $updates = ['stage' => $nextStage];

        if ($nextStage === GerekStage::Acl5Menit) {
            $updates['acl_started_at'] = now();
        }

        if ($jig->stage === GerekStage::Acl5Menit && $nextStage === GerekStage::Bilas1) {
            $updates['acl_completed_at'] = now();
        }

        if ($nextStage === GerekStage::SiapOpen) {
            $updates['gerek_completed_at'] = now();
        }

        $jig->update($updates);

        $this->activityLogger->log($operator, 'ADVANCE_STAGE', 'PROSES_JIG', [
            'proses_jig_id' => $jig->id,
            'jig_code' => $jig->jig_code,
            'stage' => $nextStage->value,
        ]);

        return $jig->fresh(['stokMasuk', 'product', 'mesin']);
    }

    /**
     * Masukkan 1 hingga maksimal 6 jig yang sudah siap ke dalam Mesin Open (dimulai dari tahap Bilas).
     *
     * @param  array{mesin_id: int, jig_ids: list<int>, notes?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function createOpenBatch(User $operator, array $data): ProsesOpen
    {
        $jigIds = array_values(array_unique(array_map('intval', $data['jig_ids'])));

        if (count($jigIds) < 1 || count($jigIds) > ProsesOpen::MAX_JIGS) {
            throw ValidationException::withMessages([
                'jig_ids' => 'Mesin Open hanya dapat menampung 1 hingga '.ProsesOpen::MAX_JIGS.' jig per proses.',
            ]);
        }

        return DB::transaction(function () use ($operator, $data, $jigIds): ProsesOpen {
            $jigs = ProsesJig::query()
                ->lockForUpdate()
                ->whereIn('id', $jigIds)
                ->get();

            if ($jigs->count() !== count($jigIds)) {
                throw ValidationException::withMessages([
                    'jig_ids' => 'Sebagian jig yang dipilih tidak ditemukan.',
                ]);
            }

            $invalidJig = $jigs->first(fn (ProsesJig $j) => $j->stage !== GerekStage::SiapOpen);
            if ($invalidJig !== null) {
                throw ValidationException::withMessages([
                    'jig_ids' => "Jig {$invalidJig->jig_code} belum berstatus Siap Masuk Open.",
                ]);
            }

            $mesin = Mesin::query()->lockForUpdate()->findOrFail($data['mesin_id']);

            $dateCode = now()->format('Ymd');
            $sequence = ProsesOpen::query()->where('batch_code', 'like', "OPN-{$dateCode}-%")->count() + 1;
            $batchCode = sprintf('OPN-%s-%03d', $dateCode, $sequence);
            while (ProsesOpen::query()->where('batch_code', $batchCode)->exists()) {
                $sequence++;
                $batchCode = sprintf('OPN-%s-%03d', $dateCode, $sequence);
            }

            $totalStay = (int) $jigs->sum('stay_quantity');
            $primaryProductId = (int) $jigs->first()->product_id;

            $openBatch = ProsesOpen::create([
                'batch_code' => $batchCode,
                'mesin_id' => $mesin->id,
                'product_id' => $primaryProductId,
                'user_id' => $operator->id,
                'stage' => OpenStage::BilasOpen,
                'jig_count' => $jigs->count(),
                'total_stay' => $totalStay,
                'started_at' => now(),
                'notes' => filled($data['notes'] ?? null) ? $data['notes'] : null,
            ]);

            ProsesJig::query()
                ->whereIn('id', $jigIds)
                ->update([
                    'open_batch_id' => $openBatch->id,
                    'stage' => GerekStage::DalamOpen,
                ]);

            if ($mesin->status === MachineStatus::Idle) {
                $mesin->update(['status' => MachineStatus::Running]);
            }

            $this->activityLogger->log($operator, 'CREATE', 'PROSES_OPEN', [
                'proses_open_id' => $openBatch->id,
                'batch_code' => $openBatch->batch_code,
                'jig_count' => $jigs->count(),
                'total_stay' => $totalStay,
            ]);

            return $openBatch->load(['mesin', 'product', 'jigs']);
        });
    }

    /**
     * Majukan tahap Mesin Open (Bilas -> Open (6 Jig) -> 200 Derajat Selesai).
     *
     * Ketika mencapai 200°C Selesai, otomatis mencatat ProduksiLog (PENDING) untuk diverifikasi Supervisor/Admin.
     *
     * @param  array{temperature_celsius?: int|null, good_quantity?: int|null, reject_quantity?: int|null, notes?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function advanceOpenStage(ProsesOpen $openBatch, User $operator, array $data = []): ProsesOpen
    {
        $nextStage = $openBatch->stage->nextStage();

        if ($nextStage === null) {
            throw ValidationException::withMessages([
                'stage' => 'Proses Open ini sudah selesai (200°C).',
            ]);
        }

        if ($nextStage === OpenStage::OpenProses) {
            $openBatch->update(['stage' => OpenStage::OpenProses]);

            $this->activityLogger->log($operator, 'ADVANCE_STAGE', 'PROSES_OPEN', [
                'proses_open_id' => $openBatch->id,
                'batch_code' => $openBatch->batch_code,
                'stage' => OpenStage::OpenProses->value,
            ]);

            return $openBatch->fresh(['mesin', 'product', 'jigs']);
        }

        // Tahap akhir: 200 Derajat -> Selesai
        $temperature = (int) ($data['temperature_celsius'] ?? ProsesOpen::TARGET_TEMPERATURE);
        if ($temperature < ProsesOpen::TARGET_TEMPERATURE) {
            throw ValidationException::withMessages([
                'temperature_celsius' => 'Suhu oven harus mencapai minimal '.ProsesOpen::TARGET_TEMPERATURE.'°C untuk menyelesaikan proses.',
            ]);
        }

        $reject = max(0, (int) ($data['reject_quantity'] ?? 0));
        $good = isset($data['good_quantity'])
            ? (int) $data['good_quantity']
            : max(0, $openBatch->total_stay - $reject);

        if ($good + $reject > $openBatch->total_stay) {
            throw ValidationException::withMessages([
                'good_quantity' => "Total Good + Reject ({$good} + {$reject}) tidak boleh melebihi total stay di batch ({$openBatch->total_stay}).",
            ]);
        }

        DB::transaction(function () use ($openBatch, $operator, $data, $temperature, $good, $reject): void {
            $openBatch->update([
                'stage' => OpenStage::Suhu200Selesai,
                'temperature_celsius' => $temperature,
                'good_quantity' => $good,
                'reject_quantity' => $reject,
                'completed_at' => now(),
                'notes' => filled($data['notes'] ?? null) ? $data['notes'] : $openBatch->notes,
            ]);

            $openBatch->jigs()->update(['stage' => GerekStage::Selesai]);

            $this->activityLogger->log($operator, 'COMPLETE', 'PROSES_OPEN', [
                'proses_open_id' => $openBatch->id,
                'batch_code' => $openBatch->batch_code,
                'temperature_celsius' => $temperature,
                'good_quantity' => $good,
                'reject_quantity' => $reject,
            ]);
        });

        $this->create($operator, [
            'mesin_id' => $openBatch->mesin_id,
            'product_id' => $openBatch->product_id,
            'open_batch_id' => $openBatch->id,
            'production_date' => today()->toDateString(),
            'good_quantity' => $good,
            'reject_quantity' => $reject,
            'total_quantity' => $good + $reject,
            'notes' => "Selesai Mesin Open ({$openBatch->batch_code}, {$openBatch->jig_count} jig, {$temperature}°C)",
        ]);

        return $openBatch->fresh(['mesin', 'product', 'jigs', 'produksiLog']);
    }

    /**
     * Catat hasil produksi baru.
     *
     * Target dihubungkan otomatis bila ada target untuk kombinasi mesin, produk, dan tanggal yang sama.
     * Mesin berstatus IDLE otomatis berubah menjadi RUNNING.
     *
     * @param  array{mesin_id: int, product_id: int, production_date: string, good_quantity: int, reject_quantity: int, total_quantity?: int|null, target_id?: int|null, open_batch_id?: int|null, notes?: string|null}  $data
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
                ->whereDate('target_date', $data['production_date'])
                ->value('id');

            $produksi = ProduksiLog::create([
                'mesin_id' => $data['mesin_id'],
                'product_id' => $data['product_id'],
                'user_id' => $operator->id,
                'target_id' => $targetId,
                'open_batch_id' => $data['open_batch_id'] ?? null,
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

        return $produksi->load(['mesin', 'product']);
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
