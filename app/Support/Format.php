<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Format angka, persen, durasi, dan tanggal gaya Indonesia untuk tampilan.
 */
class Format
{
    /**
     * Bilangan bulat dengan pemisah ribuan titik.
     */
    public static function angka(int|float|null $value): string
    {
        return number_format((float) round($value ?? 0), 0, ',', '.');
    }

    /**
     * Rasio 0..1 sebagai persen satu desimal, misalnya 0.758 menjadi "75,8%".
     */
    public static function persen(int|float|null $ratio): string
    {
        return number_format(((float) ($ratio ?? 0)) * 100, 1, ',', '.').'%';
    }

    /**
     * Durasi menit menjadi "45 mnt", "2 jam", atau "1 j 30 mnt".
     */
    public static function durasi(int|float|null $minutes): string
    {
        $minutes = (int) round($minutes ?? 0);

        if ($minutes < 60) {
            return "{$minutes} mnt";
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $rest ? "{$hours} j {$rest} mnt" : "{$hours} jam";
    }

    /**
     * Contoh: "Rabu, 16 Desember 2026".
     */
    public static function tanggalPanjang(CarbonInterface|string|null $date = null): string
    {
        return Carbon::parse($date ?? now())->locale('id')->translatedFormat('l, j F Y');
    }

    /**
     * Contoh: "16 Des".
     */
    public static function tanggalPendek(CarbonInterface|string $date): string
    {
        return Carbon::parse($date)->locale('id')->translatedFormat('j M');
    }

    /**
     * Contoh: "08.30".
     */
    public static function jamMenit(CarbonInterface|string $date): string
    {
        return Carbon::parse($date)->format('H.i');
    }

    /**
     * Klasifikasi OEE standar industri dari rasio 0..1.
     *
     * @return array{tingkat: string, label: string}
     */
    public static function klasifikasiOee(int|float|null $ratio): array
    {
        $ratio = (float) ($ratio ?? 0);

        return match (true) {
            $ratio >= 0.85 => ['tingkat' => 'hijau', 'label' => 'World Class (≥85%)'],
            $ratio >= 0.70 => ['tingkat' => 'hijau', 'label' => 'Baik / Good (≥70%)'],
            $ratio >= 0.50 => ['tingkat' => 'kuning', 'label' => 'Cukup / Acceptable (≥50%)'],
            default => ['tingkat' => 'merah', 'label' => 'Rendah / Poor (<50%)'],
        };
    }
}
