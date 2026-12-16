@use('App\Enums\DowntimeStatus')
@use('App\Enums\ProduksiStatus')
@use('App\Support\Format')
@php
    $prod = $ringkasan['production'];
    $total = $prod['actual_quantity'];
    $target = $prod['target_quantity'];
    $tercapai = $target > 0 && $total >= $target;
    $armada = $oee['fleet_average'];
    $oeeRasio = [
        'availability' => $armada['availability'] / 100,
        'performance' => $armada['performance'] / 100,
        'quality' => $armada['quality'] / 100,
        'oee' => $armada['oee'] / 100,
    ];
    $kelas = Format::klasifikasiOee($oeeRasio['oee']);
    $semuaAktif = $ringkasan['active_downtimes'];
    $mulai = $hari['mulai'];
    $akhir = $hari['akhir'];
    $sekarang = now();

    // Potong tiap downtime ke jendela harian, ubah jadi posisi persen.
    $segmen = $downtimeShift->map(function ($d) use ($mulai, $akhir, $sekarang) {
        $a = $d->start_time->greaterThan($mulai) ? $d->start_time : $mulai;
        $selesai = $d->end_time ?? $sekarang;
        $b = $selesai->lessThan($akhir) ? $selesai : $akhir;
        if ($b->lessThanOrEqualTo($a)) {
            return null;
        }
        return [
            'kiri' => $mulai->diffInSeconds($a) / 60 / 1440 * 100,
            'lebar' => $a->diffInSeconds($b) / 60 / 1440 * 100,
            'judul' => "{$d->mesin->name}: {$d->reason->description}, ".Format::jamMenit($d->start_time).'–'.($d->end_time ? Format::jamMenit($d->end_time) : 'sekarang'),
        ];
    })->filter()->values();
    $totalDowntime = (int) round($segmen->sum(fn ($s) => $s['lebar'] / 100 * 1440));

    $angkaUtama = [
        ['label' => 'Output hari ini', 'nilai' => $total, 'jenis' => 'angka', 'sub' => 'dari target '.Format::angka($target).' pcs', 'lampu' => null],
        ['label' => 'OEE keseluruhan', 'nilai' => round($oeeRasio['oee'] * 100, 1), 'jenis' => 'persen', 'sub' => $kelas['label'], 'lampu' => $kelas['tingkat']],
        ['label' => 'Mesin jalan', 'nilai' => $ringkasan['machines']['by_status']['RUNNING'], 'jenis' => 'angka', 'sub' => 'dari '.$ringkasan['machines']['total'].' mesin', 'lampu' => null],
        ['label' => 'Downtime aktif', 'nilai' => $ringkasan['downtime']['active_incidents'], 'jenis' => 'angka', 'sub' => $semuaAktif->first() ? $semuaAktif->first()->mesin->name.' sejak '.Format::jamMenit($semuaAktif->first()->start_time) : 'Semua mesin jalan', 'lampu' => $semuaAktif->isNotEmpty() ? 'merah' : null],
    ];
@endphp
<x-layouts.app judul="Beranda" menu="beranda" :segar="10">
    <div id="segar-beranda" data-segar>
        @if ($tercapai)
            <span hidden data-toast-sekali data-judul="Target hari ini tercapai" data-isi="{{ Format::angka($total) }} dari {{ Format::angka($target) }} pcs."></span>
        @endif

        {{-- Pita navy: garis waktu operasional harian (downtime ditandai merah) + 4 angka utama. --}}
        <section aria-labelledby="judul-papan" class="panel-garis relative animate-muncul overflow-hidden rounded-[1.5rem] p-5 text-putih sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="angka text-[12.5px] text-putih/65">{{ $hari['label'] }}, {{ $hari['jam'] }}</p>
                    <h1 id="judul-papan" class="mt-1 text-2xl font-extrabold tracking-tight font-stretch-semi-expanded sm:text-[1.9rem]">Kondisi produksi saat ini</h1>
                </div>
                <div class="flex items-center gap-3">
                    <span class="angka hidden text-[12px] text-putih/60 sm:inline">Diperbarui {{ $sekarang->format('H.i.s') }}</span>
                    <button type="button" data-segarkan-sekarang class="flex h-9 cursor-pointer items-center gap-2 rounded-full bg-white/10 px-3.5 text-[12.5px] font-medium hover:bg-white/15 disabled:opacity-60">
                        <x-ikon name="refresh-cw" class="size-3.5" data-ikon-putar />
                        Muat ulang
                    </button>
                </div>
            </div>

            <div class="mt-7">
                <div class="flex items-baseline justify-between text-[12px] text-putih/65">
                    <span>Garis waktu operasional</span>
                    <span class="angka">Downtime {{ Format::durasi($totalDowntime) }}, sisa hari {{ Format::durasi($hari['sisaMenit']) }}</span>
                </div>
                <div class="relative mt-3 h-4 rounded-full bg-white/[0.08]">
                    <div class="absolute inset-y-0 left-0 rounded-full bg-penunjuk/35" style="width: {{ $hari['persen'] * 100 }}%"></div>
                    @foreach ($segmen as $s)
                        <span title="{{ $s['judul'] }}" class="absolute inset-y-0.5 rounded-full bg-andon-merah" style="left: {{ $s['kiri'] }}%; width: max({{ $s['lebar'] }}%, 4px)">
                            <span class="sr-only">{{ $s['judul'] }}</span>
                        </span>
                    @endforeach
                    <span aria-hidden="true" class="absolute -inset-y-1.5 w-0.5 rounded-full bg-putih" style="left: {{ $hari['persen'] * 100 }}%"></span>
                </div>
                <div class="angka relative mt-2 h-4 text-[10.5px] text-putih/50" aria-hidden="true">
                    @foreach (range(0, 8) as $i)
                        <span @class(['absolute', '-translate-x-1/2' => $i > 0 && $i < 8, 'max-sm:hidden' => $i % 2, '-translate-x-full' => $i === 8]) style="left: {{ $i / 8 * 100 }}%">{{ str_pad($i * 3, 2, '0', STR_PAD_LEFT) }}.00</span>
                    @endforeach
                </div>
            </div>

            <dl class="mt-6 grid grid-cols-2 gap-y-5 border-t border-white/10 pt-5 lg:grid-cols-4">
                @foreach ($angkaUtama as $i => $a)
                    <div @class(['min-w-0', 'border-l border-white/10 pl-5 lg:pl-6' => $i % 2, 'lg:border-l lg:border-white/10 lg:pl-6' => $i === 2])>
                        <dt class="text-[12px] text-putih/60">{{ $a['label'] }}</dt>
                        <dd class="m-0 mt-1">
                            <span class="angka flex items-center gap-2.5 text-[1.9rem] font-semibold leading-tight tracking-tight">
                                @if ($a['lampu'])
                                    <x-lampu :tingkat="$a['lampu']" />
                                @endif
                                <span data-angka-naik="{{ $a['nilai'] }}" data-jenis="{{ $a['jenis'] }}">{{ $a['jenis'] === 'persen' ? Format::persen($a['nilai'] / 100) : Format::angka($a['nilai']) }}</span>
                            </span>
                            <span class="mt-0.5 block truncate text-[12px] text-putih/60">{{ $a['sub'] }}</span>
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ([
                ['Stok Tersedia', Format::angka($alur['stok_tersedia']).' pcs', 'Siap dipasang ke jig'],
                ['Di Mesin Gerek', Format::angka($alur['jig_di_gerek']).' jig', 'ACL / Bilas / Plating / Cat'],
                ['Siap Mesin Open', Format::angka($alur['jig_siap_open']).' jig', 'Menunggu masuk oven'],
                ['Di Mesin Open', Format::angka($alur['open_aktif']).' batch', 'Bilas / Open (maks 6 jig)'],
                ['Selesai 200°C Hari Ini', Format::angka($alur['selesai_hari_ini']).' batch', 'Sudah melewati oven 200°C'],
            ] as [$judulAlur, $nilaiAlur, $ketAlur])
                <a href="{{ route('produksi.index') }}" class="rounded-2xl border border-garis bg-putih px-4 py-3.5 transition-colors hover:border-sinyal/40">
                    <p class="text-[12px] font-medium text-tinta-2">{{ $judulAlur }}</p>
                    <p class="angka mt-1 text-xl font-bold text-tinta">{{ $nilaiAlur }}</p>
                    <p class="mt-0.5 text-[11.5px] text-tinta-2">{{ $ketAlur }}</p>
                </a>
            @endforeach
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-12">
            <div class="xl:col-span-8">
                <x-grafik-produksi :index="1" :data="$perJam" :target-total="$target ?: null" keterangan="Output produksi hari ini dibandingkan target harian." />
            </div>
            <div class="xl:col-span-4">
                <x-kartu-oee :index="2" :oee="$oeeRasio" judul="Rincian OEE Hari Ini" keterangan="Rata-rata mesin yang beroperasi hari ini." />
            </div>
            <div class="xl:col-span-5">
                <x-status-mesin :index="3" :daftar-mesin="$daftarMesin" :oee-per-mesin="collect($oee['machines'])->keyBy('mesin_id')" />
            </div>
            <div class="xl:col-span-7">
                <x-tabel-downtime :index="4" :downtimes="$downtimeTerbaru" judul="Downtime terbaru" keterangan="Lima catatan downtime terakhir.">
                    <x-slot:aksi>
                        <a href="{{ route('mesin.index', ['lingkup' => 'semua']) }}" class="shrink-0 text-[12px] font-semibold text-sinyal hover:underline">Kelola di halaman Mesin</a>
                    </x-slot:aksi>
                </x-tabel-downtime>
            </div>

            @if ($ringkasan['recent_productions']->isNotEmpty())
                <div class="xl:col-span-12">
                    <x-kartu :index="5" judul="Log Produksi Terkini" keterangan="Catatan output produksi yang baru saja dilaporkan.">
                        <x-slot:aksi>
                            <a href="{{ route('produksi.index') }}" class="text-[12px] font-semibold text-sinyal hover:underline">Buka Halaman Produksi</a>
                        </x-slot:aksi>
                        <div class="-mx-5 overflow-x-auto">
                            <table class="w-full min-w-[36rem] border-collapse text-left text-kecil">
                                <thead>
                                    <tr class="border-b border-garis text-tinta-2">
                                        <th class="py-2.5 pl-5 pr-3 font-medium">Waktu</th>
                                        <th class="px-3 py-2.5 font-medium">Mesin</th>
                                        <th class="px-3 py-2.5 font-medium">Produk</th>
                                        <th class="px-3 py-2.5 font-medium">Batch Open</th>
                                        <th class="px-3 py-2.5 text-right font-medium">Good</th>
                                        <th class="px-3 py-2.5 text-right font-medium">Reject</th>
                                        <th class="px-3 py-2.5 text-right font-medium">Total</th>
                                        <th class="py-2.5 pl-3 pr-5 text-center font-medium">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="angka divide-y divide-garis">
                                    @foreach ($ringkasan['recent_productions'] as $p)
                                        <tr>
                                            <td class="whitespace-nowrap py-3 pl-5 pr-3">{{ Format::tanggalPendek($p->production_date) }}, {{ Format::jamMenit($p->created_at) }}</td>
                                            <td class="px-3 py-3 font-semibold">{{ $p->mesin->name }}</td>
                                            <td class="px-3 py-3 text-tinta-2">{{ $p->product->name }}</td>
                                            <td class="px-3 py-3 text-tinta-2">{{ $p->openBatch?->batch_code ?? '—' }}</td>
                                            <td class="px-3 py-3 text-right font-semibold text-andon-hijau">{{ Format::angka($p->good_quantity) }}</td>
                                            <td class="px-3 py-3 text-right text-andon-merah">{{ Format::angka($p->reject_quantity) }}</td>
                                            <td class="px-3 py-3 text-right font-bold">{{ Format::angka($p->total_quantity) }}</td>
                                            <td class="py-3 pl-3 pr-5 text-center">@include('partials.status-produksi', ['status' => $p->status])</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </x-kartu>
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
