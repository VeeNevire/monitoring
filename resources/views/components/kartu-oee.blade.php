@props(['oee' => null, 'judul' => 'OEE', 'keterangan' => null, 'index' => 0])
{{-- $oee berisi rasio 0..1: availability, performance, quality, oee. --}}
@use('App\Support\Format')
@php
    $adaData = is_array($oee) && collect(['availability', 'performance', 'quality', 'oee'])->every(fn ($k) => is_numeric($oee[$k] ?? null));
    if ($adaData) {
        $kelas = Format::klasifikasiOee($oee['oee']);
        $warna = match ($kelas['tingkat']) { 'hijau' => 'bg-success', 'kuning' => 'bg-warning', default => 'bg-danger' };
    }
@endphp
<x-kartu :judul="$judul" :keterangan="$keterangan" {{ $attributes }}>
    @if (! $adaData)
        <x-kosong pesan="OEE belum dihitung." />
    @else
        <div class="display-6 fw-bold">{{ Format::persen($oee['oee']) }}</div>
        <p class="mb-3"><span class="badge {{ $warna }}">{{ $kelas['label'] }}</span></p>
        @foreach (['availability' => 'Availability', 'performance' => 'Performance', 'quality' => 'Quality'] as $kunci => $label)
            <div class="d-flex justify-content-between small">
                <span>{{ $label }}</span>
                <strong>{{ Format::persen($oee[$kunci]) }}</strong>
            </div>
            <div class="progress mb-2" style="height: 8px" role="progressbar" aria-label="{{ $label }}" aria-valuenow="{{ round($oee[$kunci] * 100) }}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: {{ max(0, min(100, $oee[$kunci] * 100)) }}%"></div>
            </div>
        @endforeach
        <small class="text-muted">OEE = Availability x Performance x Quality</small>
    @endif
</x-kartu>
