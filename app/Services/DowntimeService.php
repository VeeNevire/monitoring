<?php

namespace App\Services;

use App\Enums\DowntimeStatus;
use App\Enums\MachineStatus;
use App\Enums\NotificationType;
use App\Models\DowntimeLog;
use App\Models\DowntimeReason;
use App\Models\Mesin;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DowntimeService
{
    public function __construct(
        private ActivityLogger $activityLogger,
        private NotificationService $notificationService,
    ) {}

    /**
     * Catat downtime mesin. Downtime tanpa waktu selesai berstatus OPEN dan menghentikan mesin.
     *
     * @param  array{mesin_id: int, reason_id: int, shift_id?: int|null, start_time: string|CarbonInterface, end_time?: string|CarbonInterface|null, action_taken?: string|null}  $data
     */
    public function create(User $reporter, array $data): DowntimeLog
    {
        $startTime = Carbon::parse($data['start_time']);
        $endTime = filled($data['end_time'] ?? null) ? Carbon::parse($data['end_time']) : null;
        $durationMinutes = $endTime ? max(0, (int) round($startTime->diffInSeconds($endTime) / 60)) : null;
        $status = $endTime ? DowntimeStatus::Resolved : DowntimeStatus::Open;

        [$downtime, $mesin, $reason] = DB::transaction(function () use ($reporter, $data, $startTime, $endTime, $durationMinutes, $status): array {
            $mesin = Mesin::query()->lockForUpdate()->findOrFail($data['mesin_id']);
            $reason = DowntimeReason::findOrFail($data['reason_id']);

            $downtime = DowntimeLog::create([
                'mesin_id' => $mesin->id,
                'reason_id' => $reason->id,
                'shift_id' => $data['shift_id'] ?? null,
                'user_id' => $reporter->id,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'duration_minutes' => $durationMinutes,
                'action_taken' => filled($data['action_taken'] ?? null) ? $data['action_taken'] : null,
                'status' => $status,
                'resolved_by' => $endTime ? $reporter->id : null,
            ]);

            if ($status === DowntimeStatus::Open) {
                $mesin->update(['status' => MachineStatus::Downtime]);
            }

            $this->activityLogger->log($reporter, 'CREATE', 'DOWNTIME', [
                'downtime_id' => $downtime->id,
                'mesin_id' => $mesin->id,
                'reason' => $reason->category,
                'status' => $status->value,
            ]);

            return [$downtime, $mesin, $reason];
        });

        if ($status === DowntimeStatus::Open) {
            $this->notificationService->create(
                "⚠️ Mesin Berhenti: {$mesin->name}",
                "Mesin {$mesin->name} ({$mesin->code}) mengalami downtime kategori: {$reason->category}. Dimulai sejak {$startTime->format('H.i.s')}.",
                NotificationType::Alert,
            );
        }

        return $downtime->load(['mesin', 'reason']);
    }

    /**
     * Selesaikan downtime terbuka. Mesin kembali RUNNING bila tidak ada downtime terbuka lain.
     *
     * @throws ValidationException
     */
    public function resolve(DowntimeLog $downtime, User $resolver, string $actionTaken, ?CarbonInterface $endTime = null): DowntimeLog
    {
        if ($downtime->status === DowntimeStatus::Resolved) {
            throw ValidationException::withMessages([
                'aksi' => 'Downtime ini sudah diselesaikan sebelumnya.',
            ]);
        }

        $endTime ??= now();

        if ($endTime->lessThanOrEqualTo($downtime->start_time)) {
            throw ValidationException::withMessages([
                'aksi' => 'Waktu selesai harus setelah waktu mulai downtime.',
            ]);
        }

        $durationMinutes = max(1, (int) round($downtime->start_time->diffInSeconds($endTime) / 60));

        DB::transaction(function () use ($downtime, $resolver, $actionTaken, $endTime, $durationMinutes): void {
            $downtime->update([
                'end_time' => $endTime,
                'duration_minutes' => $durationMinutes,
                'action_taken' => $actionTaken,
                'status' => DowntimeStatus::Resolved,
                'resolved_by' => $resolver->id,
            ]);

            $hasOtherOpenDowntime = DowntimeLog::query()
                ->where('mesin_id', $downtime->mesin_id)
                ->where('status', DowntimeStatus::Open)
                ->whereKeyNot($downtime->id)
                ->exists();

            if (! $hasOtherOpenDowntime) {
                Mesin::whereKey($downtime->mesin_id)->update(['status' => MachineStatus::Running]);
            }

            $this->activityLogger->log($resolver, 'RESOLVE', 'DOWNTIME', [
                'downtime_id' => $downtime->id,
                'duration_minutes' => $durationMinutes,
                'action_taken' => $actionTaken,
            ]);
        });

        $downtime->load(['mesin', 'reason', 'resolver']);

        $this->notificationService->create(
            "✅ Downtime Terselesaikan: {$downtime->mesin->name}",
            "Downtime pada mesin {$downtime->mesin->name} telah diselesaikan setelah {$durationMinutes} menit. Solusi: {$actionTaken}",
            NotificationType::Info,
        );

        return $downtime;
    }
}
