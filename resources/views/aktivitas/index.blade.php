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
    <x-kepala-halaman judul="Log Aktivitas & Audit Trail" deskripsi="Riwayat audit seluruh aksi perubahan data, verifikasi produksi, status mesin, dan resolusi downtime." />

    <form method="GET" action="{{ route('aktivitas.index') }}" role="search" aria-label="Filter log aktivitas" class="mb-5 flex flex-wrap items-center gap-2" data-kirim-otomatis>
        <select name="module" aria-label="Modul" class="kolom-kecil">
            <option value="">Semua Modul</option>
            @foreach (ActivityLog::MODULES as $modul)
                <option value="{{ $modul }}" @selected($filter['module'] === $modul)>{{ $modul }}</option>
            @endforeach
        </select>
        <select name="action" aria-label="Aksi" class="kolom-kecil">
            <option value="">Semua Aksi</option>
            @foreach (ActivityLog::ACTIONS as $aksi)
                <option value="{{ $aksi }}" @selected($filter['action'] === $aksi)>{{ $aksi }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="tombol-garis">Terapkan</button></noscript>
    </form>

    <x-kartu judul="Riwayat Audit Trail" :keterangan="$logs->total().' rekaman aktivitas'">
        @if ($logs->isEmpty())
            <x-kosong pesan="Belum ada catatan aktivitas." />
        @else
            <div class="-mx-5 overflow-x-auto">
                <table class="w-full min-w-[42rem] border-collapse text-left text-kecil">
                    <thead>
                        <tr class="border-b border-garis text-tinta-2">
                            <th class="py-2.5 pl-5 pr-3 font-medium">Waktu</th>
                            <th class="px-3 py-2.5 font-medium">Pengguna</th>
                            <th class="px-3 py-2.5 font-medium">Modul</th>
                            <th class="px-3 py-2.5 font-medium">Aksi</th>
                            <th class="py-2.5 pl-3 pr-5 font-medium">Detail Perubahan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($logs as $log)
                            @php $entri = $rincian($log); @endphp
                            <tr class="align-top">
                                <td class="whitespace-nowrap py-3 pl-5 pr-3 font-mono text-tinta-2" title="{{ $log->ip_address }}">{{ Format::tanggalPendek($log->created_at) }}, {{ Format::jamMenit($log->created_at) }}</td>
                                <td class="whitespace-nowrap px-3 py-3 font-semibold text-tinta">{{ $log->user?->full_name ?? $log->user?->username ?? 'Sistem' }}</td>
                                <td class="whitespace-nowrap px-3 py-3"><span class="rounded-md bg-abu px-2 py-0.5 font-mono text-[11px] font-bold text-tinta-2">{{ $log->module }}</span></td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <span @class([
                                        'rounded-full px-2.5 py-0.5 text-[11px] font-bold',
                                        'bg-andon-hijau/10 text-andon-hijau' => $log->action === 'CREATE',
                                        'bg-andon-merah/10 text-andon-merah' => $log->action === 'DELETE',
                                        'bg-sinyal/10 text-sinyal' => in_array($log->action, ['VERIFY', 'RESOLVE'], true),
                                        'bg-abu text-tinta' => ! in_array($log->action, ['CREATE', 'DELETE', 'VERIFY', 'RESOLVE'], true),
                                    ])>{{ $log->action }}</span>
                                </td>
                                <td class="py-3 pl-3 pr-5">
                                    @if ($entri)
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($entri as $item)
                                                <span class="inline-flex items-center gap-1 rounded-lg bg-permukaan px-2 py-0.5 text-[11.5px] text-tinta-2 ring-1 ring-garis">
                                                    <span class="font-medium">{{ $item['label'] }}:</span>
                                                    <span class="font-semibold text-tinta">{{ $item['nilai'] }}</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-tinta-2">-</span>
                                    @endif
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
