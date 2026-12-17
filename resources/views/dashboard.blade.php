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
    $totalDowntime = (int) $downtimeShift->sum(fn ($d) => $d->duration_minutes ?? $d->elapsedMinutes());

    $angkaUtama = [
        ['label' => 'Output hari ini', 'nilai' => Format::angka($total).' pcs', 'sub' => 'Target '.Format::angka($target).' pcs', 'warna' => 'primary'],
        ['label' => 'OEE keseluruhan', 'nilai' => Format::persen($oeeRasio['oee']), 'sub' => $kelas['label'], 'warna' => 'success'],
        ['label' => 'Mesin jalan', 'nilai' => $ringkasan['machines']['by_status']['RUNNING'], 'sub' => 'dari '.$ringkasan['machines']['total'].' mesin', 'warna' => 'info'],
        ['label' => 'Downtime aktif', 'nilai' => $ringkasan['downtime']['active_incidents'], 'sub' => $semuaAktif->first() ? $semuaAktif->first()->mesin->name.' sejak '.Format::jamMenit($semuaAktif->first()->start_time) : 'Semua mesin jalan', 'warna' => 'danger'],
    ];
@endphp
<x-layouts.app judul="Beranda" menu="beranda" :segar="10">
    <div id="segar-beranda" data-segar>
        @if ($tercapai)
            <span hidden data-toast-sekali data-judul="Target hari ini tercapai" data-isi="{{ Format::angka($total) }} dari {{ Format::angka($target) }} pcs."></span>
        @endif

        <x-kepala-halaman judul="Beranda" :deskripsi="'Kondisi produksi hari ini. Total downtime hari ini: '.Format::durasi($totalDowntime).'.'">
            <x-slot:aksi>
                <span class="small text-muted align-self-center">Diperbarui {{ now()->format('H.i.s') }}</span>
                <button type="button" class="btn btn-outline-primary btn-sm" data-segarkan-sekarang>
                    <x-ikon name="refresh-cw" data-ikon-putar /> Muat ulang
                </button>
            </x-slot:aksi>
        </x-kepala-halaman>

        <div class="row g-3 mb-3">
            @foreach ($angkaUtama as $a)
                <div class="col-6 col-lg-3">
                    <div class="card border-start border-4 border-{{ $a['warna'] }} h-100">
                        <div class="card-body">
                            <div class="text-muted small">{{ $a['label'] }}</div>
                            <div class="fs-4 fw-bold">{{ $a['nilai'] }}</div>
                            <div class="small text-muted text-truncate">{{ $a['sub'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <x-kartu judul="Alur produksi">
            <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-2">
                @foreach ([
                    ['Stok Tersedia', Format::angka($alur['stok_tersedia']).' pcs', 'Siap dipasang ke jig'],
                    ['Di Mesin Gerek', Format::angka($alur['jig_di_gerek']).' jig', 'ACL / Bilas / Plating / Cat'],
                    ['Siap Mesin Open', Format::angka($alur['jig_siap_open']).' jig', 'Menunggu masuk oven'],
                    ['Di Mesin Open', Format::angka($alur['open_aktif']).' batch', 'Bilas / Open (maks 6 jig)'],
                    ['Selesai 200°C Hari Ini', Format::angka($alur['selesai_hari_ini']).' batch', 'Sudah melewati oven 200°C'],
                ] as [$judulAlur, $nilaiAlur, $ketAlur])
                    <div class="col">
                        <a href="{{ route('produksi.index') }}" class="d-block border rounded p-2 h-100 text-decoration-none text-body">
                            <div class="small text-muted">{{ $judulAlur }}</div>
                            <div class="fs-5 fw-bold">{{ $nilaiAlur }}</div>
                            <div class="small text-muted">{{ $ketAlur }}</div>
                        </a>
                    </div>
                @endforeach
            </div>
        </x-kartu>

        <div class="row g-3">
            <div class="col-xl-8">
                <x-grafik-produksi :data="$perJam" :target-total="$target ?: null" keterangan="Output produksi hari ini dibandingkan target harian." />
            </div>
            <div class="col-xl-4">
                <x-kartu-oee :oee="$oeeRasio" judul="Rincian OEE Hari Ini" keterangan="Rata-rata mesin yang beroperasi hari ini." />
            </div>
            <div class="col-xl-5">
                <x-status-mesin :daftar-mesin="$daftarMesin" :oee-per-mesin="collect($oee['machines'])->keyBy('mesin_id')" />
            </div>
            <div class="col-xl-7">
                <x-tabel-downtime :downtimes="$downtimeTerbaru" judul="Downtime terbaru" keterangan="Lima catatan downtime terakhir.">
                    <x-slot:aksi>
                        <a href="{{ route('mesin.index', ['lingkup' => 'semua']) }}" class="small">Kelola di halaman Mesin</a>
                    </x-slot:aksi>
                </x-tabel-downtime>
            </div>
        </div>

        @if ($ringkasan['recent_productions']->isNotEmpty())
            <x-kartu judul="Log Produksi Terkini" keterangan="Catatan output produksi yang baru saja dilaporkan.">
                <x-slot:aksi>
                    <a href="{{ route('produksi.index') }}" class="small">Buka halaman Produksi</a>
                </x-slot:aksi>
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Waktu</th>
                                <th>Mesin</th>
                                <th>Produk</th>
                                <th>Batch Open</th>
                                <th class="text-end">Good</th>
                                <th class="text-end">Reject</th>
                                <th class="text-end">Total</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ringkasan['recent_productions'] as $p)
                                <tr>
                                    <td class="text-nowrap">{{ Format::tanggalPendek($p->production_date) }}, {{ Format::jamMenit($p->created_at) }}</td>
                                    <td>{{ $p->mesin->name }}</td>
                                    <td>{{ $p->product->name }}</td>
                                    <td>{{ $p->openBatch?->batch_code ?? '-' }}</td>
                                    <td class="text-end text-success">{{ Format::angka($p->good_quantity) }}</td>
                                    <td class="text-end text-danger">{{ Format::angka($p->reject_quantity) }}</td>
                                    <td class="text-end fw-bold">{{ Format::angka($p->total_quantity) }}</td>
                                    <td class="text-center">@include('partials.status-produksi', ['status' => $p->status])</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-kartu>
        @endif
    </div>
</x-layouts.app>
