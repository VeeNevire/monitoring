<?php

namespace App\Enums;

enum GerekStage: string
{
    case PasangJig = 'PASANG_JIG';
    case Acl5Menit = 'ACL_5_MENIT';
    case Bilas1 = 'BILAS_1';
    case AirPlating = 'AIR_PLATING';
    case Bilas2 = 'BILAS_2';
    case MasukCat = 'MASUK_CAT';
    case SiapOpen = 'SIAP_OPEN';
    case DalamOpen = 'DALAM_OPEN';
    case Selesai = 'SELESAI';

    public function label(): string
    {
        return match ($this) {
            self::PasangJig => 'Pasang Stay ke Jik',
            self::Acl5Menit => 'Masuk ke ACL (5 Menit)',
            self::Bilas1 => 'Bilas 1',
            self::AirPlating => 'Air Plating',
            self::Bilas2 => 'Bilas 2',
            self::MasukCat => 'Masuk ke Cat',
            self::SiapOpen => 'Siap Masuk Open',
            self::DalamOpen => 'Di Mesin Open',
            self::Selesai => 'Selesai (200°C)',
        };
    }

    /**
     * Tahap berikutnya di dalam alur Mesin Gerek hingga siap masuk Mesin Open.
     */
    public function nextGerekStage(): ?self
    {
        return match ($this) {
            self::PasangJig => self::Acl5Menit,
            self::Acl5Menit => self::Bilas1,
            self::Bilas1 => self::AirPlating,
            self::AirPlating => self::Bilas2,
            self::Bilas2 => self::MasukCat,
            self::MasukCat => self::SiapOpen,
            default => null,
        };
    }

    /**
     * Label tombol aksi untuk memajukan tahap di Mesin Gerek.
     */
    public function nextActionLabel(): ?string
    {
        return match ($this) {
            self::PasangJig => 'Masuk ACL (5 Menit)',
            self::Acl5Menit => 'Lanjut Bilas 1',
            self::Bilas1 => 'Lanjut Air Plating',
            self::AirPlating => 'Lanjut Bilas 2',
            self::Bilas2 => 'Masuk ke Cat',
            self::MasukCat => 'Selesai Cat (Siap Open)',
            default => null,
        };
    }

    /**
     * Urutan angka tahap pada Mesin Gerek (1-7).
     */
    public function stepNumber(): int
    {
        return match ($this) {
            self::PasangJig => 1,
            self::Acl5Menit => 2,
            self::Bilas1 => 3,
            self::AirPlating => 4,
            self::Bilas2 => 5,
            self::MasukCat => 6,
            self::SiapOpen => 7,
            self::DalamOpen => 8,
            self::Selesai => 9,
        };
    }

    public function isInGerek(): bool
    {
        return in_array($this, [
            self::PasangJig,
            self::Acl5Menit,
            self::Bilas1,
            self::AirPlating,
            self::Bilas2,
            self::MasukCat,
        ], true);
    }
}
