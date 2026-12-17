@use('App\Enums\MachineStatus')
@use('App\Support\Format')
@php
    $tautanMasuk = auth()->check() ? route('dashboard') : route('login');
    $labelMasuk = auth()->check() ? 'Buka Dashboard' : 'Masuk';
    $fitur = [
        ['Status mesin', 'Lihat mesin yang jalan, berhenti, idle, atau sedang maintenance.'],
        ['Output dan reject', 'Catat hasil bagus dan reject setiap proses produksi.'],
        ['Downtime', 'Catat mesin berhenti beserta alasannya, lalu tutup setelah diperbaiki.'],
        ['Target harian', 'Bandingkan hasil produksi dengan target per hari.'],
        ['OEE', 'Hitung Availability x Performance x Quality untuk tiap mesin.'],
        ['Laporan Excel', 'Unduh rekap produksi, downtime, dan OEE per periode.'],
    ];
    $total = array_sum(array_column($perJam, 'aktual'));
    $targetTotal = array_sum(array_column($perJam, 'target'));
@endphp
<x-layouts.dasar judul="Pantau mesin, output, dan OEE">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('landing') }}">
                <x-logo />
                Monitoring Produksi
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-landing" aria-controls="menu-landing" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menu-landing">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="#fitur">Fitur</a></li>
                    <li class="nav-item"><a class="nav-link" href="#kondisi-lini">Kondisi mesin</a></li>
                    <li class="nav-item"><a class="nav-link" href="#cuplikan">Contoh data</a></li>
                </ul>
                <a href="{{ $tautanMasuk }}" class="btn btn-primary">{{ $labelMasuk }}</a>
            </div>
        </div>
    </nav>

    <header class="bg-white border-bottom py-5">
        <div class="container py-3">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h1 class="display-6 fw-bold">Lihat kondisi setiap mesin sebelum target meleset.</h1>
                    <p class="lead text-muted">Aplikasi untuk mencatat status mesin, hasil produksi, reject, dan downtime di satu tempat, lengkap dengan perhitungan OEE.</p>
                    <a href="{{ $tautanMasuk }}" class="btn btn-primary btn-lg me-2">{{ auth()->check() ? 'Buka Dashboard' : 'Masuk ke Dashboard' }}</a>
                    <a href="#kondisi-lini" class="btn btn-outline-secondary btn-lg">Lihat kondisi mesin</a>
                </div>
            </div>
        </div>
    </header>

    <main>
        <section id="fitur" class="py-5">
            <div class="container">
                <h2 class="h3 mb-4">Fitur</h2>
                <div class="row g-3">
                    @foreach ($fitur as [$judul, $isi])
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h3 class="h5 card-title">{{ $judul }}</h3>
                                    <p class="card-text text-muted">{{ $isi }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="kondisi-lini" class="py-5 bg-white border-top border-bottom" data-segar-landing="15">
            <div class="container" id="segar-lini" data-segar>
                <div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
                    <div>
                        <h2 class="h3 mb-0">Kondisi mesin saat ini</h2>
                        <p class="text-muted mb-0">{{ auth()->check() ? 'Data asli lini Anda' : 'Data contoh' }}, diperbarui otomatis setiap 15 detik.</p>
                    </div>
                    <small class="text-muted">Diperbarui pukul {{ now()->format('H.i.s') }}</small>
                </div>

                @if (! $lini)
                    <div class="alert alert-secondary">Belum ada mesin terdaftar. Tambahkan mesin dari dashboard.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode</th>
                                    <th>Mesin</th>
                                    <th>Status</th>
                                    <th>Keterangan</th>
                                    <th class="text-end">OEE</th>
                                    <th class="text-end">Kapasitas</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lini as $m)
                                    <tr @class(['table-danger' => $m['downtime']])>
                                        <td class="fw-bold">{{ $m['kode'] }}</td>
                                        <td>{{ $m['nama'] }}</td>
                                        <td><x-badge-status :status="$m['status']" /></td>
                                        <td>
                                            @if ($m['downtime'])
                                                {{ $m['downtime']['alasan'] }} sejak pukul {{ $m['downtime']['mulai'] }}.
                                            @elseif ($m['status'] === MachineStatus::Maintenance)
                                                Sedang perawatan terjadwal.
                                            @else
                                                Tidak ada downtime aktif.
                                            @endif
                                        </td>
                                        <td class="text-end">{{ $m['oee'] !== null ? Format::persen($m['oee']) : '-' }}</td>
                                        <td class="text-end">{{ $m['kapasitas'] ?? '-' }} pcs/jam</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <section id="cuplikan" class="py-5">
            <div class="container">
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                    <div>
                        <h2 class="h3 mb-0">Contoh data produksi per jam</h2>
                        <p class="text-muted mb-0">{{ Format::tanggalPanjang() }}, {{ $namaMesin }}</p>
                    </div>
                    <a href="{{ route('landing.contoh') }}" class="btn btn-success" data-unduh data-toast-judul="Rekap diunduh" data-toast-isi="Berisi produksi per jam, downtime, dan OEE per mesin.">Unduh contoh rekap (.xlsx)</a>
                </div>

                @if (! $perJam)
                    <div class="alert alert-secondary">Belum ada output tercatat hari ini.</div>
                @else
                    <div class="row g-3">
                        <div class="col-lg-8">
                            <x-grafik-produksi :data="$perJam" judul="Output per jam" />
                        </div>
                        <div class="col-lg-4">
                            <div class="card">
                                <div class="card-body">
                                    <table class="table table-sm mb-0">
                                        <thead>
                                            <tr><th>Jam</th><th class="text-end">Aktual</th><th class="text-end">Target</th></tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($perJam as $d)
                                                <tr>
                                                    <td>{{ $d['jam'] }}</td>
                                                    <td class="text-end">{{ $d['aktual'] }}</td>
                                                    <td class="text-end">{{ $d['target'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot class="fw-bold">
                                            <tr><td>Total</td><td class="text-end">{{ Format::angka($total) }}</td><td class="text-end">{{ Format::angka($targetTotal) }}</td></tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </main>

    <footer class="bg-dark text-white-50 py-4">
        <div class="container d-flex flex-wrap justify-content-between gap-2">
            <span>&copy; {{ now()->year }} Monitoring Produksi</span>
            <a href="{{ $tautanMasuk }}" class="link-light">{{ $labelMasuk }}</a>
        </div>
    </footer>
</x-layouts.dasar>
