<?php

namespace App\Services;

/**
 * Kalkulator OEE (Overall Equipment Effectiveness).
 *
 * 1. Availability = Operating Time / Planned Production Time × 100
 * 2. Performance  = (Ideal Cycle Time × Total Produksi) / Operating Time (detik) × 100
 * 3. Quality      = Good / Total × 100
 * 4. OEE          = Availability × Performance × Quality / 10000
 */
class OeeCalculator
{
    /**
     * Hitung metrik OEE dari parameter produksi mentah.
     *
     * @return array{planned_production_minutes: float, downtime_minutes: float, operating_minutes: float, total_quantity: int, good_quantity: int, reject_quantity: int, ideal_cycle_time_seconds: float, availability: float, performance: float, quality: float, oee: float, status: string}
     */
    public function calculate(
        float $plannedProductionMinutes,
        float $downtimeMinutes,
        float $idealCycleTimeSeconds,
        int $totalQuantity,
        int $goodQuantity,
    ): array {
        $plannedTime = max(0, $plannedProductionMinutes);
        $downtime = max(0, $downtimeMinutes);
        $cycleTime = max(0, $idealCycleTimeSeconds);

        $operatingMinutes = max(0, $plannedTime - $downtime);
        $operatingSeconds = $operatingMinutes * 60;

        $availability = $plannedTime > 0 ? ($operatingMinutes / $plannedTime) * 100 : 0;
        $availability = min(100, max(0, $availability));

        // Performance boleh melebihi 100% bila mesin lebih cepat dari cycle time ideal.
        $performance = 0;
        if ($operatingSeconds > 0 && $cycleTime > 0 && $totalQuantity > 0) {
            $performance = (($cycleTime * $totalQuantity) / $operatingSeconds) * 100;
        }
        $performance = max(0, $performance);

        $quality = $totalQuantity > 0 ? ($goodQuantity / $totalQuantity) * 100 : 0;
        $quality = min(100, max(0, $quality));

        $oee = ($availability * $performance * $quality) / 10000;

        return [
            'planned_production_minutes' => self::round($plannedTime),
            'downtime_minutes' => self::round($downtime),
            'operating_minutes' => self::round($operatingMinutes),
            'total_quantity' => $totalQuantity,
            'good_quantity' => $goodQuantity,
            'reject_quantity' => max(0, $totalQuantity - $goodQuantity),
            'ideal_cycle_time_seconds' => $cycleTime,
            'availability' => self::round($availability),
            'performance' => self::round($performance),
            'quality' => self::round($quality),
            'oee' => self::round($oee),
            'status' => self::status($oee),
        ];
    }

    /**
     * Klasifikasi OEE berdasarkan benchmark world class (dalam persen).
     */
    public static function status(float $oee): string
    {
        return match (true) {
            $oee >= 85 => 'World Class',
            $oee >= 70 => 'Good',
            $oee >= 50 => 'Acceptable',
            default => 'Poor',
        };
    }

    /**
     * Bulatkan ke dua angka desimal.
     */
    public static function round(float $value, int $decimals = 2): float
    {
        return round($value, $decimals);
    }
}
