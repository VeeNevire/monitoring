@props(['daftarMesin', 'oeePerMesin' => null, 'terpilih' => null, 'tautan' => null, 'index' => 0])
{{-- Daftar mesin dengan status. $tautan: fn(Mesin) => url agar mesin bisa dipilih. --}}
@use('App\Enums\MachineStatus')
@use('App\Support\Format')
@php
    $hitung = fn (MachineStatus $status) => $daftarMesin->where('status', $status)->count();
@endphp
<x-kartu judul="Status mesin" {{ $attributes }}>
    @if ($daftarMesin->isNotEmpty())
        <x-slot:aksi>
            <small class="text-muted">
                {{ $hitung(MachineStatus::Running) }} jalan, {{ $hitung(MachineStatus::Downtime) }} berhenti,
                {{ $hitung(MachineStatus::Maintenance) }} maintenance, {{ $hitung(MachineStatus::Idle) }} idle
            </small>
        </x-slot:aksi>
    @endif

    @if ($daftarMesin->isEmpty())
        <x-kosong pesan="Belum ada mesin terdaftar." />
    @else
        <div class="list-group">
            @foreach ($daftarMesin as $m)
                @php
                    $o = $oeePerMesin?->get($m->id);
                    $dipilih = $terpilih?->id === $m->id;
                @endphp
                @if ($tautan)
                    <a href="{{ $tautan($m) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $dipilih ? 'active' : '' }}" @if ($dipilih) aria-current="true" @endif>
                @else
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                @endif
                    <div>
                        <div class="fw-semibold">{{ $m->name }}</div>
                        <small class="{{ $dipilih ? '' : 'text-muted' }}">{{ $m->code }}@if ($o), OEE {{ Format::persen($o['metrics']['oee'] / 100) }}@endif</small>
                    </div>
                    <x-badge-status :status="$m->status" />
                @if ($tautan)
                    </a>
                @else
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</x-kartu>
