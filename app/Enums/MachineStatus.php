<?php

namespace App\Enums;

enum MachineStatus: string
{
    case Running = 'RUNNING';
    case Idle = 'IDLE';
    case Downtime = 'DOWNTIME';
    case Maintenance = 'MAINTENANCE';

    /**
     * Label status dalam bahasa lantai produksi.
     */
    public function label(): string
    {
        return match ($this) {
            self::Running => 'Jalan',
            self::Idle => 'Idle',
            self::Downtime => 'Berhenti',
            self::Maintenance => 'Maintenance',
        };
    }

    /**
     * Warna lampu andon untuk status ini.
     */
    public function andon(): string
    {
        return match ($this) {
            self::Running => 'hijau',
            self::Idle, self::Maintenance => 'kuning',
            self::Downtime => 'merah',
        };
    }

    /**
     * Keterangan singkat pada menu ubah status.
     */
    public function description(): string
    {
        return match ($this) {
            self::Running => 'Sedang berjalan',
            self::Idle => 'Siap / standby',
            self::Maintenance => 'Perawatan mesin',
            self::Downtime => 'Berhenti gangguan',
        };
    }

    /**
     * Keterangan panjang pada form master mesin.
     */
    public function formLabel(): string
    {
        return match ($this) {
            self::Idle => 'IDLE (Siap / Belum Berjalan)',
            self::Running => 'RUNNING (Sedang Berjalan)',
            self::Maintenance => 'MAINTENANCE (Pemeliharaan)',
            self::Downtime => 'DOWNTIME (Berhenti Gangguan)',
        };
    }
}
