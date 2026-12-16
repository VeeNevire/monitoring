@props([
    'data' => [],
    'judul' => 'Produksi vs target',
    'keterangan' => null,
    'labelX' => 'Jam',
    'index' => 0,
    'targetTotal' => null,
    'pesanKosong' => 'Belum ada output tercatat untuk periode ini.',
])
@use('App\Support\Format')
@php
    $data = array_values($data);
    $total = array_sum(array_column($data, 'aktual'));
    $pakaiTargetTotal = $targetTotal !== null && $targetTotal > 0;
    $target = $pakaiTargetTotal ? (int) $targetTotal : array_sum(array_column($data, 'target'));
    $puncak = max([1, ...array_column($data, 'aktual'), ...($pakaiTargetTotal ? [$target] : array_column($data, 'target'))]);

    // Skala sumbu Y "bulat": 1, 2, 2.5, 5, 10 × 10^n dengan 4 garis bantu.
    $kasar = $puncak / 4;
    $pangkat = 10 ** floor(log10($kasar));
    $langkah = collect([1, 2, 2.5, 5, 10])->map(fn ($k) => $k * $pangkat)->first(fn ($s) => $s >= $kasar);
    $atas = $langkah * 4;
    $ticks = array_map(fn ($i) => $i * $langkah, range(4, 0));

    $n = max(1, count($data));
    // Garis target: datar setinggi target harian bila targetTotal diisi, atau bertangga per segmen.
    $titik = [];
    if ($pakaiTargetTotal) {
        $yTarget = 100 - ($target / $atas * 100);
        $titik = ['0,'.$yTarget, '100,'.$yTarget];
    } else {
        foreach ($data as $i => $d) {
            $y = 100 - ($d['target'] / $atas * 100);
            $titik[] = ($i / $n * 100).','.$y;
            $titik[] = (($i + 1) / $n * 100).','.$y;
        }
    }
@endphp
<x-kartu :index="$index" {{ $attributes }}>
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-[15px] font-semibold tracking-tight">{{ $judul }}</h2>
            @if ($keterangan)
                <p class="mt-0.5 text-[12px] text-tinta-2">{{ $keterangan }}</p>
            @endif
        </div>
        @if (count($data))
            <p class="angka text-right text-kecil">
                <span class="text-lead font-extrabold">{{ Format::angka($total) }}</span>
                <span class="text-tinta-2"> dari {{ Format::angka($target) }} pcs</span>
            </p>
        @endif
    </div>

    @if (! count($data))
        <x-kosong :pesan="$pesanKosong" tinggi="h-72" />
    @else
        <ul class="mb-2 flex gap-5 text-kecil text-tinta-2" aria-label="Keterangan grafik">
            <li class="flex items-center gap-2"><span class="size-3 rounded-[3px] bg-sinyal" aria-hidden="true"></span>Aktual</li>
            <li class="flex items-center gap-2"><span class="h-0 w-4 border-t-2 border-dashed border-tinta" aria-hidden="true"></span>Target</li>
        </ul>

        <div class="flex h-72 gap-2" role="img" aria-label="{{ $judul }}: total {{ $total }} pcs dari target {{ $target }} pcs.">
            <div class="angka flex w-10 shrink-0 flex-col justify-between pb-6 text-right text-[12px] text-tinta-2" aria-hidden="true">
                @foreach ($ticks as $tick)
                    <span class="-translate-y-1/2 leading-none first:translate-y-0 last:translate-y-0">{{ Format::angka($tick) }}</span>
                @endforeach
            </div>
            <div class="flex min-w-0 flex-1 flex-col">
                <div class="relative flex-1 border-b border-badan-2">
                    @foreach (range(0, 3) as $garis)
                        <span class="absolute inset-x-0 border-t border-garis" style="top: {{ $garis * 25 }}%" aria-hidden="true"></span>
                    @endforeach
                    <div class="absolute inset-0 flex items-end">
                        @foreach ($data as $d)
                            @php
                                $targetBar = $pakaiTargetTotal ? $target : $d['target'];
                                $selisih = $d['aktual'] - $targetBar;
                            @endphp
                            <div class="group relative flex h-full flex-1 items-end justify-center px-[12%] hover:bg-abu/70">
                                <div class="w-full max-w-11 rounded-t-[4px] bg-sinyal" style="height: {{ min(100, $d['aktual'] / $atas * 100) }}%"></div>
                                <div class="angka pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 hidden w-max -translate-x-1/2 rounded-xl bg-tinta px-3.5 py-2.5 text-kecil text-putih shadow-lg group-hover:block">
                                    <p class="font-semibold">{{ $labelX }} {{ $d['jam'] }}</p>
                                    <p class="mt-1">Aktual {{ Format::angka($d['aktual']) }} pcs</p>
                                    <p>{{ $pakaiTargetTotal ? 'Target Harian' : 'Target' }} {{ Format::angka($targetBar) }} pcs</p>
                                    <p class="text-putih/75">{{ $selisih >= 0 ? 'Lebih '.Format::angka($selisih) : 'Kurang '.Format::angka(-$selisih) }} pcs</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <svg class="pointer-events-none absolute inset-0 size-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                        <polyline points="{{ implode(' ', $titik) }}" fill="none" class="stroke-tinta" stroke-width="2" stroke-dasharray="6 4" vector-effect="non-scaling-stroke" />
                    </svg>
                </div>
                <div class="angka flex h-6 items-end text-[12px] text-tinta-2" aria-hidden="true">
                    @foreach ($data as $d)
                        <span class="flex-1 truncate text-center">{{ $d['jam'] }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        <table class="sr-only">
            <caption>{{ $judul }}</caption>
            <thead><tr><th scope="col">{{ $labelX }}</th><th scope="col">Aktual</th><th scope="col">Target</th></tr></thead>
            <tbody>
                @foreach ($data as $d)
                    <tr><td>{{ $d['jam'] }}</td><td>{{ $d['aktual'] }}</td><td>{{ $d['target'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-kartu>
