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
    $warnaOee = fn (float $oee) => match (Format::klasifikasiOee($oee)['tingkat']) { 'hijau' => 'text-success', 'kuning' => 'text-warning', default => 'text-danger' };
@endphp
<x-layouts.app judul="Laporan" menu="laporan" :segar="null">
    <x-kepala-halaman judul="Laporan Produksi" deskripsi="Rekap output produksi, OEE mesin, dan downtime per periode.">
        <x-slot:aksi>
            <a href="{{ route('laporan.export', ['dari' => $laporan['dari'], 'sampai' => $laporan['sampai']]) }}" class="btn btn-success btn-sm" data-unduh
                data-toast-judul="Laporan diunduh" data-toast-isi="{{ Format::tanggalPendek($laporan['dari']) }} sampai {{ Format::tanggalPendek($laporan['sampai']) }}.">
                <x-ikon name="file-spreadsheet" /> Unduh Excel
            </a>
        </x-slot:aksi>
    </x-kepala-halaman>

    <form method="GET" action="{{ route('laporan.index') }}" role="search" aria-label="Periode laporan" class="row g-2 align-items-center mb-3" data-kirim-otomatis>
        <input type="hidden" name="tab" value="{{ $tab }}" data-input-tab>
        <div class="col-auto">
            <div class="input-group input-group-sm">
                <span class="input-group-text">Dari</span>
                <input type="date" name="dari" value="{{ $laporan['dari'] }}" max="{{ $laporan['sampai'] }}" class="form-control" aria-label="Dari tanggal">
                <span class="input-group-text">sampai</span>
                <input type="date" name="sampai" value="{{ $laporan['sampai'] }}" min="{{ $laporan['dari'] }}" class="form-control" aria-label="Sampai tanggal">
            </div>
        </div>
        <div class="col-auto">
            <div class="btn-group btn-group-sm" role="group" aria-label="Periode cepat">
                @foreach ($preset as $label => [$a, $b])
                    @php $aktif = $laporan['dari'] === $a->toDateString() && $laporan['sampai'] === $b->toDateString(); @endphp
                    <a href="{{ route('laporan.index', ['dari' => $a->toDateString(), 'sampai' => $b->toDateString(), 'tab' => $tab]) }}" class="btn {{ $aktif ? 'btn-secondary' : 'btn-outline-secondary' }}" aria-pressed="{{ $aktif ? 'true' : 'false' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
        <noscript><div class="col-auto"><button type="submit" class="btn btn-sm btn-secondary">Terapkan</button></div></noscript>
    </form>

    @if ($kesalahan)
        <div class="alert alert-danger" role="alert">
            <strong>Periode tidak valid.</strong> {{ $kesalahan }} Menampilkan 7 hari terakhir.
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-4">
            <x-kartu judul="Rekap Periode">
                <table class="table table-sm mb-0">
                    <tbody>
                        @foreach ([
                            ['Total hasil aktual', Format::angka($r['hasil']).' pcs', 'dari target '.Format::angka($r['target']).' pcs'],
                            ['Pencapaian target', $r['target'] ? Format::persen($r['hasil'] / $r['target']) : '0,0%', null],
                            ['Produk reject', Format::angka($r['reject']).' pcs', $r['hasil'] ? Format::persen($r['reject'] / $r['hasil']) : '0,0%'],
                            ['Total downtime', Format::durasi($r['downtime_menit']), null],
                            ['Jumlah hari', count($laporan['per_hari']).' hari', null],
                        ] as [$label, $nilai, $sub])
                            <tr>
                                <td class="text-muted">{{ $label }}</td>
                                <td class="text-end">
                                    <strong>{{ $nilai }}</strong>
                                    @if ($sub)
                                        <div class="small text-muted">{{ $sub }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-kartu>

            <x-kartu-oee :oee="['availability' => $r['availability'], 'performance' => $r['performance'], 'quality' => $r['quality'], 'oee' => $r['oee']]"
                judul="OEE Rata-rata" keterangan="Rata-rata mesin yang beroperasi dalam periode." />
        </div>

        <div class="col-lg-8">
            <x-grafik-produksi :data="$grafik" judul="Produksi per hari" keterangan="Total produksi harian dibandingkan target." label-x="Tanggal" />

            <div class="card mb-3">
                <div class="card-header bg-white">
                    <ul class="nav nav-tabs card-header-tabs" role="tablist" aria-label="Rincian laporan" data-tabs>
                        @foreach ($tabs as $nilai => $label)
                            <li class="nav-item" role="presentation">
                                <a href="{{ route('laporan.index', ['dari' => $laporan['dari'], 'sampai' => $laporan['sampai'], 'tab' => $nilai]) }}" role="tab" id="tab-{{ $nilai }}"
                                    aria-controls="panel-{{ $nilai }}" aria-selected="{{ $tab === $nilai ? 'true' : 'false' }}" data-tab="{{ $nilai }}"
                                    class="nav-link {{ $tab === $nilai ? 'active' : '' }}">{{ $label }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="card-body">
                    <div id="panel-hari" role="tabpanel" aria-labelledby="tab-hari" data-panel="hari" @if ($tab !== 'hari') hidden @endif>
                        <div class="table-responsive" style="max-height: 420px">
                            <table class="table table-sm table-striped mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th class="text-end">Hasil</th>
                                        <th class="text-end">Target</th>
                                        <th class="text-end">Reject</th>
                                        <th class="text-end">Downtime</th>
                                        <th class="text-end">OEE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($laporan['per_hari'] as $h)
                                        <tr>
                                            <td>{{ Format::tanggalPendek($h['tanggal']) }}</td>
                                            <td class="text-end fw-semibold">{{ Format::angka($h['hasil']) }}</td>
                                            <td class="text-end">{{ Format::angka($h['target']) }}</td>
                                            <td class="text-end text-danger">{{ Format::angka($h['reject']) }}</td>
                                            <td class="text-end text-nowrap">{{ Format::durasi($h['downtime_menit']) }}</td>
                                            <td class="text-end {{ $warnaOee($h['oee']) }}">{{ Format::persen($h['oee']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div id="panel-mesin" role="tabpanel" aria-labelledby="tab-mesin" data-panel="mesin" @if ($tab !== 'mesin') hidden @endif>
                        @if (empty($laporan['per_mesin']))
                            <x-kosong pesan="Belum ada mesin terdaftar." />
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm table-striped mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Mesin</th>
                                            <th class="text-end">Hasil</th>
                                            <th class="text-end">Reject</th>
                                            <th class="text-end">Downtime</th>
                                            <th class="text-end">OEE</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($laporan['per_mesin'] as $m)
                                            <tr>
                                                <td>{{ $m['nama'] }}<div class="small text-muted">{{ $m['kode'] }}</div></td>
                                                <td class="text-end fw-semibold">{{ Format::angka($m['hasil']) }}</td>
                                                <td class="text-end text-danger">{{ Format::angka($m['reject']) }}</td>
                                                <td class="text-end text-nowrap">{{ Format::durasi($m['downtime_menit']) }}</td>
                                                <td class="text-end {{ $warnaOee($m['oee']) }}">{{ Format::persen($m['oee']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    <div id="panel-kategori" role="tabpanel" aria-labelledby="tab-kategori" data-panel="kategori" @if ($tab !== 'kategori') hidden @endif>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Kategori penyebab downtime</th>
                                        <th class="text-center">Kejadian</th>
                                        <th class="text-end">Total durasi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($laporan['category_breakdown'] as $c)
                                        <tr>
                                            <td>{{ $c['category'] }}</td>
                                            <td class="text-center">{{ $c['count'] }} kali</td>
                                            <td class="text-end text-nowrap">{{ Format::durasi($c['duration_minutes']) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada downtime tercatat pada periode ini.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
