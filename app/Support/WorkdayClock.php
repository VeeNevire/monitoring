<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Garis waktu operasional harian (00.00–24.00) untuk papan ringkasan tanpa pembagian shift.
 */
class WorkdayClock
{
    public const DAY_MINUTES = 1440;

    /**
     * Progres waktu operasional hari ini.
     *
     * @return array{label: string, jam: string, mulai: Carbon, akhir: Carbon, mulaiJam: int, persen: float, sisaMenit: int}
     */
    public static function progress(?CarbonInterface $now = null): array
    {
        $now = Carbon::instance($now ?? now());
        $start = $now->copy()->startOfDay();
        $end = $start->copy()->addDay();
        $elapsed = max(0, $start->diffInSeconds($now) / 60);

        return [
            'label' => 'Operasional Harian',
            'jam' => '00.00–24.00',
            'mulai' => $start,
            'akhir' => $end,
            'mulaiJam' => 0,
            'persen' => min(1, $elapsed / self::DAY_MINUTES),
            'sisaMenit' => (int) max(0, round(self::DAY_MINUTES - $elapsed)),
        ];
    }
}
