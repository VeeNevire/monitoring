@use('App\Models\ActivityLog')
@use('App\Support\Format')
@use('Illuminate\Support\Str')
@php
    $labelKunci = [
        'mesin_id' => 'ID Mesin',
        'produksi_id' => 'ID Produksi',
        'downtime_id' => 'ID Downtime',
        'target_id' => 'ID Target',
        'user_id' => 'ID Pengguna',
        'product_id' => 'ID Produk',
        'batch_code' => 'Kode Batch',
        'jig_code' => 'Kode Jig',
        'stage' => 'Tahap',
        'reason_id' => 'ID Alasan',
        'code' => 'Kode',
        'name' => 'Nama',
        'status' => 'Status',
        'updated_fields' => 'Bagian diubah',
        'total_quantity' => 'Total',
        'good_quantity' => 'Bagus',
        'reject_quantity' => 'Reject',
        'target_quantity' => 'Target',
        'production_date' => 'Tanggal',
        'duration_minutes' => 'Durasi',
        'action_taken' => 'Tindakan',
        'notes' => 'Catatan',
        'username' => 'Username',
        'role' => 'Peran',
    ];
    $rincian = function (ActivityLog $log) use ($labelKunci): array {
        $detail = $log->decodedDetails();
        if ($detail === null || $detail === '') {
            return [];
        }
        if (! is_array($detail)) {
            return [['label' => 'Keterangan', 'nilai' => (string) $detail]];
        }
        $hasil = [];
        foreach ($detail as $kunci => $nilai) {
            if ($nilai === null || $nilai === '' || $nilai === []) {
                continue;
            }
            $teks = is_array($nilai) ? implode(', ', array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $nilai)) : (is_bool($nilai) ? ($nilai ? 'ya' : 'tidak') : (string) $nilai);
            if ($kunci === 'duration_minutes') {
                $teks .= ' menit';
            }
            $hasil[] = ['label' => $labelKunci[$kunci] ?? Str::title(str_replace('_', ' ', (string) $kunci)), 'nilai' => $teks];
        }
        return $hasil;
    };
@endphp
<x-layouts.app judul="Log Aktivitas" menu="aktivitas" :segar="null">
    <x-kepala-halaman judul="Log Aktivitas" deskripsi="Riwayat perubahan data, verifikasi produksi, status mesin, dan penyelesaian downtime." />

    <form method="GET" action="{{ route('aktivitas.index') }}" role="search" aria-label="Filter log aktivitas" class="row g-2 align-items-center mb-3" data-kirim-otomatis>
        <div class="col-auto">
            <select name="module" aria-label="Modul" class="form-select form-select-sm">
                <option value="">Semua modul</option>
                @foreach (ActivityLog::MODULES as $modul)
                    <option value="{{ $modul }}" @selected($filter['module'] === $modul)>{{ $modul }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <select name="action" aria-label="Aksi" class="form-select form-select-sm">
                <option value="">Semua aksi</option>
                @foreach (ActivityLog::ACTIONS as $aksi)
                    <option value="{{ $aksi }}" @selected($filter['action'] === $aksi)>{{ $aksi }}</option>
                @endforeach
            </select>
        </div>
        <noscript><div class="col-auto"><button type="submit" class="btn btn-sm btn-secondary">Terapkan</button></div></noscript>
    </form>

    <x-kartu judul="Riwayat Aktivitas" :keterangan="$logs->total().' catatan aktivitas'">
        @if ($logs->isEmpty())
            <x-kosong pesan="Belum ada catatan aktivitas." />
        @else
            <div class="table-responsive">
                <table class="table table-sm table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Modul</th>
                            <th>Aksi</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            @php $entri = $rincian($log); @endphp
                            <tr>
                                <td class="text-nowrap text-muted" title="{{ $log->ip_address }}">{{ Format::tanggalPendek($log->created_at) }}, {{ Format::jamMenit($log->created_at) }}</td>
                                <td class="text-nowrap">{{ $log->user?->full_name ?? $log->user?->username ?? 'Sistem' }}</td>
                                <td><span class="badge text-bg-light border">{{ $log->module }}</span></td>
                                <td>
                                    <span @class([
                                        'badge',
                                        'text-bg-success' => $log->action === 'CREATE',
                                        'text-bg-danger' => $log->action === 'DELETE',
                                        'text-bg-primary' => in_array($log->action, ['VERIFY', 'RESOLVE'], true),
                                        'text-bg-secondary' => ! in_array($log->action, ['CREATE', 'DELETE', 'VERIFY', 'RESOLVE'], true),
                                    ])>{{ $log->action }}</span>
                                </td>
                                <td class="small">
                                    @forelse ($entri as $item)
                                        <span class="me-2"><span class="text-muted">{{ $item['label'] }}:</span> {{ $item['nilai'] }}</span>
                                    @empty
                                        <span class="text-muted">-</span>
                                    @endforelse
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.paginasi', ['paginator' => $logs])
        @endif
    </x-kartu>
</x-layouts.app>
