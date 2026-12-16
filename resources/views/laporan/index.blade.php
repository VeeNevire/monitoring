@use('App\Support\Format')
@php
    $r = $laporan['ringkasan'];
    $grafik = array_map(fn ($h) => ['jam' => Format::tanggalPendek($h['tanggal']), 'aktual' => $h['hasil'], 'target' => $h['target']], $laporan['per_hari']);
    $preset = [
        '7 hari' => [today()->subDays(6), today()],
        '30 hari' => [today()->subDays(29), today()],
        'Bulan ini' => [today()->startOfMonth(), today()],
    ];
    $tabs = ['hari' => 'Per hari', 'mesin' => 'Per mesin', 'kategori' => 'Kategori Downtime'];
@endphp
<x-layouts.app judul="Laporan" menu="laporan" :segar="null">
    <x-kepala-halaman judul="Laporan Analisis Produksi" deskripsi="Rekapitulasi output produksi, efektivitas mesin (OEE), dan analisis downtime per periode kerja.">
        <x-slot:aksi>
            <a href="{{ route('laporan.export', ['dari' => $laporan['dari'], 'sampai' => $laporan['sampai']]) }}" class="tombol-utama" data-unduh
                data-toast-judul="Laporan diunduh" data-toast-isi="{{ Format::tanggalPendek($laporan['dari']) }} sampai {{ Format::tanggalPendek($laporan['sampai']) }}.">
                <x-ikon name="file-spreadsheet" class="size-4" />
                Unduh Excel
            </a>
        </x-slot:aksi>
    </x-kepala-halaman>

    <form method="GET" action="{{ route('laporan.index') }}" role="search" aria-label="Periode laporan" class="mb-5 flex flex-wrap items-center gap-2" data-kirim-otomatis>
        <input type="hidden" name="tab" value="{{ $tab }}" data-input-tab>
        <label class="flex items-center gap-2 text-kecil text-tinta-2">
            Dari
            <input type="date" name="dari" value="{{ $laporan['dari'] }}" max="{{ $laporan['sampai'] }}" class="kolom-kecil angka">
        </label>
        <label class="flex items-center gap-2 text-kecil text-tinta-2">
            sampai
            <input type="date" name="sampai" value="{{ $laporan['sampai'] }}" min="{{ $laporan['dari'] }}" class="kolom-kecil angka">
        </label>
        <span class="mx-1 hidden h-5 w-px bg-garis sm:block" aria-hidden="true"></span>
        @foreach ($preset as $label => [$a, $b])
            @php $aktif = $laporan['dari'] === $a->toDateString() && $laporan['sampai'] === $b->toDateString(); @endphp
            <a href="{{ route('laporan.index', ['dari' => $a->toDateString(), 'sampai' => $b->toDateString(), 'tab' => $tab]) }}" aria-pressed="{{ $aktif ? 'true' : 'false' }}"
                @class(['rounded-full px-3.5 py-2 text-kecil font-semibold ring-1', 'bg-tinta text-putih ring-tinta' => $aktif, 'bg-putih text-tinta ring-garis hover:ring-tinta' => ! $aktif])>{{ $label }}</a>
        @endforeach
        <noscript><button type="submit" class="tombol-garis">Terapkan</button></noscript>
    </form>

    @if ($kesalahan)
        <div role="alert" class="mb-5 rounded-2xl bg-andon-merah/[0.06] p-4 text-kecil">
            <p class="font-semibold text-andon-merah">Periode tidak valid.</p>
            <p class="mt-1 text-tinta-2">{{ $kesalahan }} Menampilkan 7 hari terakhir.</p>
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <x-kartu :index="0" judul="Rekap Periode">
                <dl class="angka divide-y divide-garis">
                    @foreach ([
                        ['Total hasil aktual', Format::angka($r['hasil']).' pcs', 'dari target '.Format::angka($r['target']).' pcs'],
                        ['Pencapaian target', $r['target'] ? Format::persen($r['hasil'] / $r['target']) : '0,0%', null],
                        ['Produk reject', Format::angka($r['reject']).' pcs', $r['hasil'] ? Format::persen($r['reject'] / $r['hasil']) : '0,0%'],
                        ['Total downtime', Format::durasi($r['downtime_menit']), null],
                        ['Jumlah hari evaluasi', count($laporan['per_hari']).' hari', null],
                    ] as [$label, $nilai, $sub])
                        <div class="flex items-baseline justify-between gap-4 py-3 first:pt-0 last:pb-0">
                            <dt class="text-kecil text-tinta-2">{{ $label }}</dt>
                            <dd class="m-0 text-right">
                                <span class="font-bold">{{ $nilai }}</span>
                                @if ($sub)
                                    <span class="block text-[0.75rem] text-tinta-2">{{ $sub }}</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-kartu>
        </div>

        <div class="lg:col-span-8">
            <x-grafik-produksi :index="1" :data="$grafik"
                judul="Produksi per hari" keterangan="Total produksi harian dibandingkan target rencana." label-x="Tanggal" />
        </div>

        <div class="lg:col-span-4">
            <x-kartu-oee :index="2" :oee="['availability' => $r['availability'], 'performance' => $r['performance'], 'quality' => $r['quality'], 'oee' => $r['oee']]"
                judul="OEE Rata-rata Armada" keterangan="Rata-rata mesin yang beroperasi dalam periode." />
        </div>

        <div class="lg:col-span-8">
            <x-kartu :index="3" judul="Rincian Breakdown">
                <x-slot:aksi>
                    <div role="tablist" aria-label="Rincian laporan" class="flex rounded-full bg-abu p-1 text-kecil font-semibold" data-tabs>
                        @foreach ($tabs as $nilai => $label)
                            <a href="{{ route('laporan.index', ['dari' => $laporan['dari'], 'sampai' => $laporan['sampai'], 'tab' => $nilai]) }}" role="tab" id="tab-{{ $nilai }}"
                                aria-controls="panel-{{ $nilai }}" aria-selected="{{ $tab === $nilai ? 'true' : 'false' }}" data-tab="{{ $nilai }}"
                                class="rounded-full px-3.5 py-1 text-tinta-2 hover:text-tinta aria-selected:bg-putih aria-selected:text-tinta aria-selected:shadow-sm">{{ $label }}</a>
                        @endforeach
                    </div>
                </x-slot:aksi>

                <div id="panel-hari" role="tabpanel" aria-labelledby="tab-hari" data-panel="hari" @if ($tab !== 'hari') hidden @endif>
                    <div class="-mx-5 max-h-[26rem] overflow-auto">
                        <table class="angka w-full min-w-[34rem] border-collapse text-left text-kecil">
                            <thead class="sticky top-0 bg-putih">
                                <tr class="border-b border-garis text-tinta-2">
                                    <th scope="col" class="py-2.5 pl-5 pr-3 font-medium">Tanggal</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Hasil</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Target</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Reject</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Downtime</th>
                                    <th scope="col" class="px-3 py-2.5 pr-5 text-right font-medium">OEE</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-garis">
                                @foreach ($laporan['per_hari'] as $h)
                                    <tr>
                                        <td class="whitespace-nowrap py-2.5 pl-5 pr-3 font-semibold">{{ Format::tanggalPendek($h['tanggal']) }}</td>
                                        <td class="px-3 py-2.5 text-right font-semibold text-tinta">{{ Format::angka($h['hasil']) }}</td>
                                        <td class="px-3 py-2.5 text-right">{{ Format::angka($h['target']) }}</td>
                                        <td class="px-3 py-2.5 text-right text-andon-merah">{{ Format::angka($h['reject']) }}</td>
                                        <td class="whitespace-nowrap px-3 py-2.5 text-right">{{ Format::durasi($h['downtime_menit']) }}</td>
                                        <td class="px-3 py-2.5 pr-5 text-right"><span class="inline-flex items-center justify-end gap-2"><x-lampu :tingkat="Format::klasifikasiOee($h['oee'])['tingkat']" class="h-2 w-2.5" />{{ Format::persen($h['oee']) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="panel-mesin" role="tabpanel" aria-labelledby="tab-mesin" data-panel="mesin" @if ($tab !== 'mesin') hidden @endif>
                    @if (empty($laporan['per_mesin']))
                        <x-kosong pesan="Belum ada mesin terdaftar." tinggi="h-56" />
                    @else
                        <div class="-mx-5 overflow-x-auto">
                            <table class="angka w-full min-w-[34rem] border-collapse text-left text-kecil">
                                <thead>
                                    <tr class="border-b border-garis text-tinta-2">
                                        <th scope="col" class="py-2.5 pl-5 pr-3 font-medium">Mesin</th>
                                        <th scope="col" class="px-3 py-2.5 text-right font-medium">Hasil</th>
                                        <th scope="col" class="px-3 py-2.5 text-right font-medium">Reject</th>
                                        <th scope="col" class="px-3 py-2.5 text-right font-medium">Downtime</th>
                                        <th scope="col" class="px-3 py-2.5 pr-5 text-right font-medium">OEE</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-garis">
                                    @foreach ($laporan['per_mesin'] as $m)
                                        <tr>
                                            <td class="py-2.5 pl-5 pr-3">
                                                <span class="font-semibold text-tinta">{{ $m['nama'] }}</span>
                                                <span class="block font-mono text-[0.75rem] text-tinta-2">{{ $m['kode'] }}</span>
                                            </td>
                                            <td class="px-3 py-2.5 text-right font-semibold text-tinta">{{ Format::angka($m['hasil']) }}</td>
                                            <td class="px-3 py-2.5 text-right text-andon-merah">{{ Format::angka($m['reject']) }}</td>
                                            <td class="whitespace-nowrap px-3 py-2.5 text-right">{{ Format::durasi($m['downtime_menit']) }}</td>
                                            <td class="px-3 py-2.5 pr-5 text-right"><span class="inline-flex items-center justify-end gap-2"><x-lampu :tingkat="Format::klasifikasiOee($m['oee'])['tingkat']" class="h-2 w-2.5" />{{ Format::persen($m['oee']) }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div id="panel-kategori" role="tabpanel" aria-labelledby="tab-kategori" data-panel="kategori" @if ($tab !== 'kategori') hidden @endif>
                    <div class="-mx-5 overflow-x-auto">
                        <table class="angka w-full min-w-[34rem] border-collapse text-left text-kecil">
                            <thead>
                                <tr class="border-b border-garis text-tinta-2">
                                    <th scope="col" class="py-2.5 pl-5 pr-3 font-medium">Kategori Penyebab Downtime</th>
                                    <th scope="col" class="px-3 py-2.5 text-center font-medium">Frekuensi Kejadian</th>
                                    <th scope="col" class="px-3 py-2.5 pr-5 text-right font-medium">Total Durasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-garis">
                                @forelse ($laporan['category_breakdown'] as $c)
                                    <tr>
                                        <td class="py-2.5 pl-5 pr-3 font-semibold text-tinta">{{ $c['category'] }}</td>
                                        <td class="px-3 py-2.5 text-center font-bold text-sinyal">{{ $c['count'] }} kali</td>
                                        <td class="whitespace-nowrap px-3 py-2.5 pr-5 text-right font-bold">{{ Format::durasi($c['duration_minutes']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="py-6 text-center text-tinta-2">Tidak ada downtime tercatat pada periode ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </x-kartu>
        </div>
    </div>
</x-layouts.app>
