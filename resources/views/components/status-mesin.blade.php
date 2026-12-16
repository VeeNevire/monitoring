@props(['daftarMesin', 'oeePerMesin' => null, 'terpilih' => null, 'tautan' => null, 'index' => 0])
{{-- Kartu per mesin dengan lampu status. $tautan: fn(Mesin) => url agar kartu bisa dipilih. --}}
@use('App\Enums\MachineStatus')
@use('App\Support\Format')
@php
    $hitung = fn (MachineStatus $status) => $daftarMesin->where('status', $status)->count();
@endphp
<x-kartu :index="$index" {{ $attributes }}>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-[15px] font-semibold tracking-tight">Status mesin</h2>
        @if ($daftarMesin->isNotEmpty())
            <p class="angka flex flex-wrap gap-x-4 gap-y-1 text-kecil text-tinta-2">
                <span>{{ $hitung(MachineStatus::Running) }} jalan</span>
                <span>{{ $hitung(MachineStatus::Downtime) }} berhenti</span>
                <span>{{ $hitung(MachineStatus::Maintenance) }} maintenance</span>
                <span>{{ $hitung(MachineStatus::Idle) }} idle</span>
            </p>
        @endif
    </div>

    @if ($daftarMesin->isEmpty())
        <x-kosong pesan="Belum ada mesin terdaftar." tinggi="h-56" />
    @else
        <ul class="grid gap-3 sm:grid-cols-2">
            @foreach ($daftarMesin as $m)
                @php
                    $ikon = match (strtoupper(substr($m->code, 0, 3))) {
                        'PRS' => 'hammer',
                        'WLD' => 'flame',
                        'PNT' => 'paint-bucket',
                        default => 'cog',
                    };
                    $o = $oeePerMesin?->get($m->id);
                    $dipilih = $terpilih?->id === $m->id;
                    $cincin = match ($m->status) {
                        MachineStatus::Downtime => 'ring-andon-merah/40 bg-andon-merah/[0.05]',
                        MachineStatus::Maintenance => 'ring-andon-kuning/50 bg-andon-kuning/[0.06]',
                        default => 'ring-garis',
                    };
                    $kelas = "flex w-full items-start gap-3 rounded-2xl p-3.5 text-left ring-1 {$cincin}";
                @endphp
                <li>
                    @if ($tautan)
                        <a href="{{ $tautan($m) }}" @if ($dipilih) aria-current="true" @endif
                            class="{{ $kelas }} transition-shadow hover:ring-tinta {{ $dipilih ? 'ring-2 !ring-sinyal' : '' }}">
                    @else
                        <div class="{{ $kelas }}">
                    @endif
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-tinta text-putih">
                            <x-ikon :name="$ikon" class="size-4.5" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center justify-between gap-2">
                                <span class="truncate font-semibold">{{ $m->name }}</span>
                                <span class="angka shrink-0 text-kecil text-tinta-2">{{ $m->code }}</span>
                            </span>
                            <span class="mt-1.5 flex flex-wrap items-center justify-between gap-2">
                                <x-badge-status :status="$m->status" />
                                @if ($o)
                                    <span class="angka flex items-center gap-1.5 text-kecil text-tinta-2">
                                        <x-lampu :tingkat="Format::klasifikasiOee($o['metrics']['oee'] / 100)['tingkat']" class="h-2 w-2.5" />
                                        OEE {{ Format::persen($o['metrics']['oee'] / 100) }}
                                    </span>
                                @endif
                            </span>
                        </span>
                    @if ($tautan)
                        </a>
                    @else
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</x-kartu>
