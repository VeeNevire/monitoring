<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Jadwal shift pabrik: 1 = 07.00–15.00, 2 = 15.00–23.00, 3 = 23.00–07.00.
 */
class ShiftClock
{
    public const SHIFT_MINUTES = 480;

    /**
     * @var array<int, array{label: string, jam: string, mulai: int}>
     */
    public const SHIFTS = [
        1 => ['label' => 'Shift 1', 'jam' => '07.00–15.00', 'mulai' => 7],
        2 => ['label' => 'Shift 2', 'jam' => '15.00–23.00', 'mulai' => 15],
        3 => ['label' => 'Shift 3', 'jam' => '23.00–07.00', 'mulai' => 23],
    ];

    /**
     * Nomor shift yang sedang berjalan.
     */
    public static function current(?CarbonInterface $now = null): int
    {
        $hour = ($now ?? now())->hour;

        return match (true) {
            $hour >= 7 && $hour < 15 => 1,
            $hour >= 15 && $hour < 23 => 2,
            default => 3,
        };
    }

    /**
     * Seberapa jauh shift berjalan.
     *
     * @return array{shift: int, label: string, jam: string, mulai: Carbon, akhir: Carbon, mulaiJam: int, persen: float, sisaMenit: int}
     */
    public static function progress(?CarbonInterface $now = null): array
    {
        $now = Carbon::instance($now ?? now());
        $shift = self::current($now);
        $startHour = self::SHIFTS[$shift]['mulai'];

        $start = $now->copy()->setTime($startHour, 0);
        if ($start->greaterThan($now)) {
            // Shift 3 setelah tengah malam dimulai kemarin.
            $start->subDay();
        }

        $elapsed = max(0, $start->diffInSeconds($now) / 60);

        return [
            'shift' => $shift,
            'label' => self::SHIFTS[$shift]['label'],
            'jam' => self::SHIFTS[$shift]['jam'],
            'mulai' => $start,
            'akhir' => $start->copy()->addMinutes(self::SHIFT_MINUTES),
            'mulaiJam' => $startHour,
            'persen' => min(1, $elapsed / self::SHIFT_MINUTES),
            'sisaMenit' => (int) max(0, round(self::SHIFT_MINUTES - $elapsed)),
        ];
    }

    /**
     * Pilih shift master yang jamnya mencakup waktu sekarang.
     *
     * @template TShift of \App\Models\Shift
     *
     * @param  iterable<TShift>  $shifts
     * @return TShift|null
     */
    public static function matchingShift(iterable $shifts, ?CarbonInterface $now = null): mixed
    {
        $time = ($now ?? now())->format('H:i');
        $first = null;

        foreach ($shifts as $shift) {
            $first ??= $shift;
            $start = $shift->start_time;
            $end = $shift->end_time;

            $inRange = $start <= $end
                ? $time >= $start && $time < $end
                : $time >= $start || $time < $end;

            if ($inRange) {
                return $shift;
            }
        }

        return $first;
    }
}
