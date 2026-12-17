@props([
    'data' => [],
    'judul' => 'Produksi vs target',
    'keterangan' => null,
    'labelX' => 'Jam',
    'index' => 0,
    'targetTotal' => null,
    'pesanKosong' => 'Belum ada output tercatat untuk periode ini.',
])
{{-- Grafik batang sederhana: tinggi batang = aktual, garis putus-putus = target. --}}
@use('App\Support\Format')
@php
    $data = array_values($data);
    $total = array_sum(array_column($data, 'aktual'));
    $pakaiTargetTotal = $targetTotal !== null && $targetTotal > 0;
    $target = $pakaiTargetTotal ? (int) $targetTotal : array_sum(array_column($data, 'target'));
    $puncak = max([1, ...array_column($data, 'aktual'), ...($pakaiTargetTotal ? [$target] : array_column($data, 'target'))]);
    $atas = $puncak * 1.1;
@endphp
<x-kartu :judul="$judul" :keterangan="$keterangan" {{ $attributes }}>
    @if (count($data))
        <x-slot:aksi>
            <span class="small"><strong>{{ Format::angka($total) }}</strong> dari {{ Format::angka($target) }} pcs</span>
        </x-slot:aksi>
    @endif

    @if (! count($data))
        <x-kosong :pesan="$pesanKosong" />
    @else
        <div class="grafik d-flex align-items-end border-bottom position-relative" role="img" aria-label="{{ $judul }}: total {{ $total }} pcs dari target {{ $target }} pcs.">
            @foreach ($data as $d)
                @php
                    $targetBar = $pakaiTargetTotal ? $target : $d['target'];
                    $tercapai = $d['aktual'] >= $targetBar;
                @endphp
                <div class="flex-fill h-100 d-flex flex-column justify-content-end align-items-center position-relative"
                    title="{{ $labelX }} {{ $d['jam'] }}: aktual {{ Format::angka($d['aktual']) }} pcs, target {{ Format::angka($targetBar) }} pcs">
                    <small class="mb-1">{{ Format::angka($d['aktual']) }}</small>
                    <div class="batang rounded-top {{ $tercapai ? 'bg-success' : 'bg-primary' }}" style="height: {{ min(100, $d['aktual'] / $atas * 100) }}%"></div>
                    @unless ($pakaiTargetTotal)
                        <div class="position-absolute w-100 border-top border-2 border-danger" style="bottom: {{ $targetBar / $atas * 100 }}%; border-top-style: dashed !important"></div>
                    @endunless
                </div>
            @endforeach
            @if ($pakaiTargetTotal)
                <div class="position-absolute start-0 end-0 border-top border-2 border-danger" style="bottom: {{ $target / $atas * 100 }}%; border-top-style: dashed !important"></div>
            @endif
        </div>
        <div class="d-flex small text-muted">
            @foreach ($data as $d)
                <div class="flex-fill text-center text-truncate">{{ $d['jam'] }}</div>
            @endforeach
        </div>
        <div class="small text-muted mt-2">
            <span class="badge bg-primary">&nbsp;</span> Aktual
            <span class="badge bg-success ms-2">&nbsp;</span> Mencapai target
            <span class="ms-2 text-danger">- - -</span> Target
        </div>
    @endif
</x-kartu>
