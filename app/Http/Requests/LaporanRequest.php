<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class LaporanRequest extends FormRequest
{
    /**
     * Rentang laporan terpanjang (hari) agar rekap per hari tetap ringan.
     */
    public const MAX_DAYS = 92;

    /**
     * Pesan kesalahan rentang tanggal; halaman tetap tampil dengan rentang default.
     */
    private ?string $periodError = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                [$start, $end] = $this->period();

                if ($start->diffInDays($end) + 1 > self::MAX_DAYS) {
                    $validator->errors()->add('sampai', 'Rentang laporan maksimal '.self::MAX_DAYS.' hari.');
                }
            },
        ];
    }

    /**
     * Jangan redirect: halaman laporan menampilkan pesan kesalahan di tempat.
     */
    protected function failedValidation(ValidatorContract $validator): void
    {
        $this->periodError = $validator->errors()->first();
    }

    public function periodError(): ?string
    {
        return $this->periodError;
    }

    /**
     * Rentang laporan, default 7 hari terakhir. Input tidak valid memakai rentang default.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function period(): array
    {
        $useInput = $this->periodError === null;
        $end = $useInput && $this->filled('sampai') ? Carbon::parse($this->input('sampai')) : today();
        $start = $useInput && $this->filled('dari') ? Carbon::parse($this->input('dari')) : $end->copy()->subDays(6);

        return [$start->startOfDay(), $end->startOfDay()];
    }
}
