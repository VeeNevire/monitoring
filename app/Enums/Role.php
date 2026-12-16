<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'ADMIN';
    case Operator = 'OPERATOR';
    case Supervisor = 'SUPERVISOR';
    case Manager = 'MANAGER';

    /**
     * Nama lengkap peran untuk tampilan.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator Sistem',
            self::Supervisor => 'Supervisor Produksi',
            self::Operator => 'Operator Produksi',
            self::Manager => 'Manajer Produksi',
        };
    }

    /**
     * Singkatan peran untuk avatar.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Admin => 'ADM',
            self::Supervisor => 'SPV',
            self::Operator => 'OPR',
            self::Manager => 'MGR',
        };
    }

    /**
     * Keterangan hak akses pada form pengguna.
     */
    public function description(): string
    {
        return match ($this) {
            self::Operator => 'Input Produksi & Downtime',
            self::Supervisor => 'Verifikasi & Target',
            self::Manager => 'Monitoring & Laporan',
            self::Admin => 'Hak Akses Penuh',
        };
    }
}
