@props(['oee' => null, 'judul' => 'OEE', 'keterangan' => null, 'index' => 0])
{{--
    Angka OEE besar + 3 komponen sebagai "tangga kerugian": tiap baris = sisa waktu produktif
    setelah dikalikan komponen tersebut. $oee berisi rasio 0..1: availability, performance, quality, oee.
--}}
@use('App\Support\Format')
@php
    $adaData = is_array($oee) && collect(['availability', 'performance', 'quality', 'oee'])->every(fn ($k) => is_numeric($oee[$k] ?? null));
    if ($adaData) {
        $kelas = Format::klasifikasiOee($oee['oee']);
        $batangAkhir = match ($kelas['tingkat']) { 'hijau' => 'bg-andon-hijau', 'kuning' => 'bg-andon-kuning', default => 'bg-andon-merah' };
        $tangga = [
            ['label' => 'Availability', 'nilai' => $oee['availability'], 'sisa' => $oee['availability'], 'rugi' => 'waktu berhenti'],
            ['label' => 'Performance', 'nilai' => $oee['performance'], 'sisa' => $oee['availability'] * $oee['performance'], 'rugi' => 'jalan lambat'],
            ['label' => 'Quality', 'nilai' => $oee['quality'], 'sisa' => $oee['availability'] * $oee['performance'] * $oee['quality'], 'rugi' => 'produk reject'],
        ];
    }
@endphp
<x-kartu :index="$index" {{ $attributes }}>
    <h2 class="text-[15px] font-semibold tracking-tight">{{ $judul }}</h2>
    @if ($keterangan)
        <p class="mt-0.5 text-[12px] text-tinta-2">{{ $keterangan }}</p>
    @endif
    <div class="mt-5">
        @if (! $adaData)
            <x-kosong pesan="OEE belum dihitung." tinggi="h-56" />
        @else
            <div class="flex flex-wrap items-end gap-x-4 gap-y-1">
                <p class="angka text-[3rem] font-extrabold leading-none font-stretch-semi-expanded">{{ Format::persen($oee['oee']) }}</p>
                <p class="mb-1 flex items-center gap-2 text-kecil font-semibold">
                    <x-lampu :tingkat="$kelas['tingkat']" />
                    {{ $kelas['label'] }}
                </p>
            </div>
            <ol class="mt-6 space-y-3.5" aria-label="Komponen OEE">
                @foreach ($tangga as $i => $t)
                    <li>
                        <div class="flex items-baseline justify-between gap-3 text-kecil">
                            <span class="text-tinta-2">@if ($i > 0)<span aria-hidden="true">× </span>@endif{{ $t['label'] }}</span>
                            <span class="angka font-semibold">{{ Format::persen($t['nilai']) }}</span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-abu" title="Berkurang karena {{ $t['rugi'] }}">
                            <div class="h-full rounded-full transition-[width] duration-500 {{ $loop->last ? $batangAkhir : 'bg-tinta' }}" style="width: {{ max(0, min(100, $t['sisa'] * 100)) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ol>
            <p class="mt-4 text-[0.75rem] text-tinta-2">Panjang batang adalah sisa waktu produktif setelah tiap kerugian.</p>
        @endif
    </div>
</x-kartu>
