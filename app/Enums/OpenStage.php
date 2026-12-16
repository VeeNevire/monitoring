<?php

namespace App\Enums;

enum OpenStage: string
{
    case BilasOpen = 'BILAS_OPEN';
    case OpenProses = 'OPEN_PROSES';
    case Suhu200Selesai = 'SUHU_200_SELESAI';

    public function label(): string
    {
        return match ($this) {
            self::BilasOpen => 'Bilas (Sebelum Open)',
            self::OpenProses => 'Open (Maks. 6 Jig)',
            self::Suhu200Selesai => '200 Derajat — Selesai',
        };
    }

    public function nextStage(): ?self
    {
        return match ($this) {
            self::BilasOpen => self::OpenProses,
            self::OpenProses => self::Suhu200Selesai,
            self::Suhu200Selesai => null,
        };
    }

    public function nextActionLabel(): ?string
    {
        return match ($this) {
            self::BilasOpen => 'Masukkan ke Mesin Open',
            self::OpenProses => 'Capai 200°C & Selesai',
            self::Suhu200Selesai => null,
        };
    }
}
