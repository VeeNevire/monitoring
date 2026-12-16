@use('App\Enums\GerekStage')
@use('App\Enums\OpenStage')
@use('App\Enums\ProduksiStatus')
@use('App\Enums\Role')
@use('App\Models\ProsesOpen')
@use('App\Support\Format')
@php
    $pengguna = auth()->user();
    $bisaCatat = $pengguna->hasRole(Role::Operator, Role::Admin, Role::Supervisor);
    $bisaVerifikasi = $pengguna->hasRole(Role::Admin, Role::Supervisor);
    $formLama = old('_form');
    $totalBagus = $logs->sum('good_quantity');
    $totalReject = $logs->sum('reject_quantity');
    $totalHasil = $logs->sum('total_quantity');
    $produkUtama = $daftarProduk->first();
    $gerekTahap = [
        GerekStage::PasangJig,
        GerekStage::Acl5Menit,
        GerekStage::Bilas1,
        GerekStage::AirPlating,
        GerekStage::Bilas2,
        GerekStage::MasukCat,
    ];
@endphp
<x-layouts.app judul="Produksi" menu="produksi" :segar="null">
    <x-kepala-halaman judul="Produksi Cat Stay Spion Depan" deskripsi="Alur kerja dari stok datang, proses di Mesin Gerek, proses di Mesin Open (maks. 6 jig), hingga selesai pada suhu 200°C." />

    {{-- Panduan Alur Singkat (Mudah dibaca & dijelaskan) --}}
    <div class="mb-5 rounded-2xl border border-garis bg-putih p-4 sm:p-5">
        <p class="mb-3 text-[12px] font-semibold uppercase tracking-wide text-tinta-2">Alur Produksi</p>
        <div class="grid gap-3 md:grid-cols-4">
            <div class="rounded-xl border border-garis bg-permukaan/60 p-3.5">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-bold text-tinta">1. Stok Datang</span>
                    <span class="angka rounded-full bg-putih px-2 py-0.5 text-[11px] font-semibold text-tinta border border-garis">{{ Format::angka($stokTersedia->sum('remaining_quantity')) }} pcs</span>
                </div>
                <p class="mt-1.5 text-[12px] text-tinta-2">Catat stok <strong>{{ $produkUtama?->name ?? 'Stay Spion Depan' }}</strong> yang masuk sebelum dipasang ke jig.</p>
            </div>
            <div class="rounded-xl border border-sinyal/25 bg-sinyal/5 p-3.5">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-bold text-sinyal">2. Mesin Gerek</span>
                    <span class="angka rounded-full bg-putih px-2 py-0.5 text-[11px] font-semibold text-sinyal border border-sinyal/20">{{ $jigsInGerek->count() }} jig</span>
                </div>
                <p class="mt-1.5 text-[12px] text-tinta-2">Pasang ke Jik → ACL 5 Menit → Bilas → Air Plating → Bilas → Masuk ke Cat.</p>
            </div>
            <div class="rounded-xl border border-andon-kuning/30 bg-andon-kuning/5 p-3.5">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-bold text-andon-kuning">3. Mesin Open</span>
                    <span class="angka rounded-full bg-putih px-2 py-0.5 text-[11px] font-semibold text-tinta border border-garis">{{ $jigsSiapOpen->count() }} siap · {{ $openBatches->where('stage', '!=', OpenStage::Suhu200Selesai)->count() }} proses</span>
                </div>
                <p class="mt-1.5 text-[12px] text-tinta-2">Bilas → Open (maks. 6 jig) → Panaskan sampai suhu <strong>200°C</strong>.</p>
            </div>
            <div class="rounded-xl border border-andon-hijau/30 bg-andon-hijau/5 p-3.5">
                <div class="flex items-center justify-between">
                    <span class="text-[12px] font-bold text-andon-hijau">4. Selesai &amp; Verifikasi</span>
                    <span class="angka rounded-full bg-putih px-2 py-0.5 text-[11px] font-semibold text-andon-hijau border border-andon-hijau/20">{{ Format::angka($totalBagus) }} bagus</span>
                </div>
                <p class="mt-1.5 text-[12px] text-tinta-2">Setelah 200°C selesai, Supervisor / Admin memverifikasi hasil bagus &amp; reject.</p>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('produksi.index') }}" role="search" aria-label="Filter log produksi" class="mb-5 flex flex-wrap items-center gap-2" data-kirim-otomatis>
        <input type="date" name="tanggal" aria-label="Tanggal" value="{{ $filter['tanggal'] }}" class="kolom-kecil angka">
        <select name="mesin_id" aria-label="Mesin" class="kolom-kecil">
            <option value="">Semua mesin</option>
            @foreach ($daftarMesin as $m)
                <option value="{{ $m->id }}" @selected($filter['mesin_id'] === $m->id)>[{{ $m->code }}] {{ $m->name }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="tombol-garis">Terapkan</button></noscript>
        @if ($bisaCatat)
            <div class="ml-auto flex flex-wrap items-center gap-2">
                <button type="button" data-buka-modal="modal-stok" class="tombol-garis">
                    <x-ikon name="plus" class="size-4" />
                    1. Catat Stok Datang
                </button>
                <button type="button" data-buka-modal="modal-jig" class="tombol-garis" @disabled($stokTersedia->isEmpty())>
                    <x-ikon name="plus" class="size-4" />
                    2. Pasang ke Jig (Gerek)
                </button>
                <button type="button" data-buka-modal="modal-open" class="tombol-utama" @disabled($jigsSiapOpen->isEmpty())>
                    <x-ikon name="plus" class="size-4" />
                    3. Masuk Mesin Open ({{ $jigsSiapOpen->count() }} siap)
                </button>
            </div>
        @endif
    </form>

    <div class="grid gap-5 lg:grid-cols-12">
        {{-- Bagian 1: Stok Datang --}}
        <div class="lg:col-span-5">
            <x-kartu :index="0" judul="1. Stok Datang (Stay Spion Depan)" :keterangan="$stokMasuk->count().' catatan stok masuk terakhir'">
                @if ($stokMasuk->isEmpty())
                    <x-kosong pesan="Belum ada stok datang. Klik '1. Catat Stok Datang' di atas." tinggi="h-40" />
                @else
                    <div class="-mx-5 overflow-x-auto">
                        <table class="angka w-full border-collapse text-left text-kecil">
                            <thead>
                                <tr class="border-b border-garis text-tinta-2">
                                    <th class="py-2.5 pl-5 pr-3 font-medium">Batch &amp; Tanggal</th>
                                    <th class="px-3 py-2.5 text-right font-medium">Datang</th>
                                    <th class="px-3 py-2.5 text-right font-medium">Sisa</th>
                                    @if ($bisaCatat)
                                        <th class="py-2.5 pl-3 pr-5 text-right font-medium">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-garis">
                                @foreach ($stokMasuk as $s)
                                    <tr>
                                        <td class="py-3 pl-5 pr-3">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-semibold text-tinta">{{ $s->batch_code }}</span>
                                                @if ($s->audited_at)
                                                    <span title="Diaudit {{ $s->auditor?->full_name }} ({{ Format::tanggalPendek($s->audited_at) }})" class="rounded-full bg-andon-hijau/10 px-2 py-0.5 text-[10px] font-semibold text-andon-hijau">Diaudit</span>
                                                @else
                                                    <span class="rounded-full bg-abu px-2 py-0.5 text-[10px] font-medium text-tinta-2">Belum audit</span>
                                                @endif
                                            </div>
                                            <span class="block text-[11px] text-tinta-2">{{ $s->product->name }} · {{ Format::tanggalPendek($s->received_date) }}</span>
                                        </td>
                                        <td class="px-3 py-3 text-right">{{ Format::angka($s->quantity) }} pcs</td>
                                        <td class="px-3 py-3 text-right font-bold {{ $s->remaining_quantity > 0 ? 'text-sinyal' : 'text-tinta-2' }}">{{ Format::angka($s->remaining_quantity) }} pcs</td>
                                        @if ($bisaCatat)
                                            <td class="py-3 pl-3 pr-5 text-right">
                                                <div class="flex items-center justify-end gap-1.5">
                                                    @if ($bisaVerifikasi)
                                                        <button type="button"
                                                            data-buka-modal="modal-audit-stok"
                                                            data-audit-action="{{ route('produksi.stok.audit', $s) }}"
                                                            data-audit-batch="{{ $s->batch_code }}"
                                                            data-audit-date="{{ $s->received_date->toDateString() }}"
                                                            data-audit-qty="{{ $s->quantity }}"
                                                            data-audit-notes="{{ $s->notes ?? '' }}"
                                                            data-audit-catatan="{{ $s->audit_notes ?? '' }}"
                                                            class="tombol-garis !h-7 !px-2.5 !text-[11.5px]">
                                                            Audit
                                                        </button>
                                                    @endif
                                                    @if ($s->remaining_quantity > 0)
                                                        <button type="button" data-buka-modal="modal-jig" data-stok-id="{{ $s->id }}" class="tombol-garis !h-7 !px-2.5 !text-[11.5px]">
                                                            Pasang ke Jig →
                                                        </button>
                                                    @elseif (! $bisaVerifikasi)
                                                        <span class="text-[11px] text-tinta-2">Habis</span>
                                                    @endif
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-kartu>
        </div>

        {{-- Bagian 2: Mesin Gerek --}}
        <div class="lg:col-span-7">
            <x-kartu :index="1" judul="2. Proses Mesin Gerek (Per Jig)" :keterangan="$jigsInGerek->count().' jig sedang diproses'">
                @if ($jigsInGerek->isEmpty())
                    <x-kosong pesan="Tidak ada jig di Mesin Gerek. Pilih 'Pasang ke Jig →' pada stok yang tersedia." tinggi="h-40" />
                @else
                    <div class="space-y-3">
                        @foreach ($jigsInGerek as $jig)
                            <div class="rounded-xl border border-garis bg-permukaan/50 p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="angka text-[14px] font-bold text-tinta">{{ $jig->jig_code }}</span>
                                        <span class="ml-2 rounded-md bg-putih px-2 py-0.5 text-[11.5px] font-semibold text-tinta border border-garis angka">{{ $jig->stay_quantity }} pcs {{ $jig->product->name }}</span>
                                        <span class="mt-0.5 block text-[11.5px] text-tinta-2">{{ $jig->mesin->name }} · Dari stok {{ $jig->stokMasuk->batch_code }}</span>
                                    </div>
                                    @if ($bisaCatat && $jig->stage->nextActionLabel())
                                        <form method="POST" action="{{ route('produksi.gerek.advance', $jig) }}" data-kirim-sekali>
                                            @csrf
                                            <button type="submit" class="tombol-utama !h-8 !px-3.5 !text-[12px]">
                                                {{ $jig->stage->nextActionLabel() }} →
                                            </button>
                                        </form>
                                    @endif
                                </div>
                                <div class="mt-3 grid grid-cols-3 gap-1.5 sm:grid-cols-6">
                                    @foreach ($gerekTahap as $tahap)
                                        @php
                                            $aktif = $jig->stage === $tahap;
                                            $lewat = $jig->stage->stepNumber() > $tahap->stepNumber();
                                        @endphp
                                        <div @class([
                                            'rounded-lg px-2 py-1.5 text-center text-[11px] font-medium leading-tight',
                                            'bg-sinyal text-putih font-semibold shadow-sm' => $aktif,
                                            'bg-andon-hijau/15 text-andon-hijau' => $lewat,
                                            'bg-putih text-tinta-2 border border-garis' => ! $aktif && ! $lewat,
                                        ])>
                                            {{ $tahap->label() }}
                                        </div>
                                    @endforeach
                                </div>
                                @if ($jig->stage === GerekStage::Acl5Menit && $jig->acl_started_at)
                                    <p class="angka mt-2 text-[11.5px] font-medium text-sinyal">Mulai ACL pada {{ Format::jamMenit($jig->acl_started_at) }} (durasi standar 5 menit)</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-kartu>
        </div>

        {{-- Bagian 3: Mesin Open (Maks 6 Jig -> 200 Derajat Selesai) --}}
        <div class="lg:col-span-12">
            <x-kartu :index="2" judul="3. Proses Mesin Open (Bilas → Open Maks. 6 Jig → 200°C Selesai)" :keterangan="$jigsSiapOpen->count().' jig siap masuk mesin open'">
                <x-slot:aksi>
                    @if ($bisaCatat && $jigsSiapOpen->isNotEmpty())
                        <button type="button" data-buka-modal="modal-open" class="tombol-utama !h-8 !px-3 !text-[12px]">
                            Masukkan ke Mesin Open ({{ $jigsSiapOpen->count() }} siap) →
                        </button>
                    @endif
                </x-slot:aksi>

                @if ($jigsSiapOpen->isNotEmpty())
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-sinyal/25 bg-sinyal/5 px-4 py-3 text-kecil">
                        <div>
                            <span class="font-semibold text-sinyal">Jig Selesai dari Mesin Gerek ({{ $jigsSiapOpen->count() }} jig siap masuk Open):</span>
                            <span class="ml-1 text-tinta-2">
                                {{ $jigsSiapOpen->map(fn ($j) => "{$j->jig_code} ({$j->stay_quantity} pcs)")->implode(', ') }}
                            </span>
                        </div>
                    </div>
                @endif

                @if ($openBatches->isEmpty())
                    <x-kosong pesan="Belum ada batch di Mesin Open untuk tanggal ini." tinggi="h-32" />
                @else
                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach ($openBatches as $batch)
                            <div class="rounded-xl border border-garis bg-permukaan/40 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <span class="angka text-base font-bold text-tinta">{{ $batch->batch_code }}</span>
                                        <span class="ml-2 inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $batch->stage === OpenStage::Suhu200Selesai ? 'bg-andon-hijau/15 text-andon-hijau' : 'bg-andon-kuning/15 text-andon-kuning' }}">
                                            {{ $batch->stage->label() }}
                                        </span>
                                        <p class="mt-1 text-kecil text-tinta-2">
                                            {{ $batch->mesin->name }} · {{ $batch->product->name }} · <strong class="angka text-tinta">{{ $batch->jig_count }}/{{ ProsesOpen::MAX_JIGS }} jig ({{ $batch->total_stay }} pcs)</strong>
                                        </p>
                                    </div>
                                    @if ($batch->stage === OpenStage::Suhu200Selesai)
                                        <span class="angka rounded-lg bg-andon-hijau/10 px-2.5 py-1 text-[12px] font-bold text-andon-hijau">
                                            {{ $batch->temperature_celsius }}°C · {{ $batch->good_quantity }} bagus / {{ $batch->reject_quantity }} reject
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    @foreach ($batch->jigs as $bj)
                                        <span class="angka rounded-md border border-garis bg-putih px-2 py-0.5 text-[11px] text-tinta-2">{{ $bj->jig_code }} ({{ $bj->stay_quantity }})</span>
                                    @endforeach
                                </div>

                                @if ($bisaCatat && $batch->stage === OpenStage::BilasOpen)
                                    <form method="POST" action="{{ route('produksi.open.advance', $batch) }}" class="mt-3" data-kirim-sekali>
                                        @csrf
                                        <button type="submit" class="tombol-utama !h-8 !px-3.5 !text-[12px]">
                                            {{ $batch->stage->nextActionLabel() }} →
                                        </button>
                                    </form>
                                @elseif ($bisaCatat && $batch->stage === OpenStage::OpenProses)
                                    <form method="POST" action="{{ route('produksi.open.advance', $batch) }}" class="mt-3 grid grid-cols-3 gap-2 border-t border-garis pt-3" data-kirim-sekali>
                                        @csrf
                                        <div>
                                            <label class="mb-1 block text-[11px] font-medium text-tinta-2">Suhu (°C)</label>
                                            <input type="number" name="temperature_celsius" min="200" max="500" value="200" required class="kolom-kecil angka w-full">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[11px] font-medium text-tinta-2">Bagus (Good)</label>
                                            <input type="number" name="good_quantity" min="0" max="{{ $batch->total_stay }}" value="{{ $batch->total_stay }}" required class="kolom-kecil angka w-full">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[11px] font-medium text-tinta-2">Reject</label>
                                            <input type="number" name="reject_quantity" min="0" max="{{ $batch->total_stay }}" value="0" required class="kolom-kecil angka w-full">
                                        </div>
                                        <div class="col-span-3">
                                            <button type="submit" class="tombol-utama !h-8 w-full !text-[12px]">
                                                Capai 200°C &amp; Selesai Produksi
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-kartu>
        </div>

        {{-- Bagian 4: Log Hasil Produksi & Verifikasi Admin/Supervisor --}}
        <div class="lg:col-span-12">
            <x-kartu :index="3" judul="4. Hasil Selesai (200°C) & Verifikasi Supervisor / Admin" :keterangan="$logs->count().' catatan hasil selesai'">
                @if ($logs->isEmpty())
                    <x-kosong pesan="Belum ada hasil produksi selesai 200°C untuk tanggal ini." tinggi="h-36" />
                @else
                    <div class="-mx-5 overflow-x-auto">
                        <table class="angka w-full min-w-[42rem] border-collapse text-left text-kecil">
                            <thead>
                                <tr class="border-b border-garis text-tinta-2">
                                    <th scope="col" class="py-2.5 pl-5 pr-3 font-medium">Waktu</th>
                                    <th scope="col" class="px-3 py-2.5 font-medium">Batch Open</th>
                                    <th scope="col" class="px-3 py-2.5 font-medium">Mesin</th>
                                    <th scope="col" class="px-3 py-2.5 font-medium">Produk</th>
                                    <th scope="col" class="px-3 py-2.5 font-medium">Operator</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Bagus</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Reject</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Total</th>
                                    <th scope="col" class="px-3 py-2.5 text-center font-medium">Status</th>
                                    @if ($bisaVerifikasi)
                                        <th scope="col" class="py-2.5 pl-3 pr-5 text-right font-medium">Verifikasi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-garis">
                                @foreach ($logs as $p)
                                    <tr>
                                        <td class="whitespace-nowrap py-3 pl-5 pr-3">{{ Format::tanggalPendek($p->production_date) }}, {{ Format::jamMenit($p->created_at) }}</td>
                                        <td class="px-3 py-3 font-semibold">{{ $p->openBatch?->batch_code ?? '—' }}</td>
                                        <td class="px-3 py-3">{{ $p->mesin->name }}</td>
                                        <td class="px-3 py-3 text-tinta-2">{{ $p->product->name }}</td>
                                        <td class="px-3 py-3 text-tinta-2">{{ $p->operator?->full_name ?? '—' }}</td>
                                        <td class="px-3 py-3 text-right font-semibold text-andon-hijau">{{ Format::angka($p->good_quantity) }}</td>
                                        <td class="px-3 py-3 text-right text-andon-merah">{{ Format::angka($p->reject_quantity) }}</td>
                                        <td class="px-3 py-3 text-right font-bold">{{ Format::angka($p->total_quantity) }}</td>
                                        <td class="px-3 py-3 text-center" @if ($p->notes) title="{{ $p->notes }}" @endif>@include('partials.status-produksi', ['status' => $p->status])</td>
                                        @if ($bisaVerifikasi)
                                            <td class="py-3 pl-3 pr-5 text-right">
                                                @if ($p->status === ProduksiStatus::Pending)
                                                    <div class="flex items-center justify-end gap-1">
                                                        @foreach ([[ProduksiStatus::Verified, 'Verifikasi', 'bg-andon-hijau/10 text-andon-hijau hover:bg-andon-hijau/20'], [ProduksiStatus::Rejected, 'Tolak', 'bg-andon-merah/10 text-andon-merah hover:bg-andon-merah/20']] as [$status, $label, $warna])
                                                            <form method="POST" action="{{ route('produksi.verify', $p) }}" data-kirim-sekali>
                                                                @csrf
                                                                <input type="hidden" name="status" value="{{ $status->value }}">
                                                                <button type="submit" class="cursor-pointer rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $warna }}">{{ $label }}</button>
                                                            </form>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-tinta font-semibold">
                                    <td colspan="5" class="py-3 pl-5 pr-3">Total Rekap</td>
                                    <td class="px-3 py-3 text-right text-andon-hijau">{{ Format::angka($totalBagus) }}</td>
                                    <td class="px-3 py-3 text-right text-andon-merah">{{ Format::angka($totalReject) }}</td>
                                    <td class="px-3 py-3 text-right">{{ Format::angka($totalHasil) }}</td>
                                    <td colspan="{{ $bisaVerifikasi ? 2 : 1 }}"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </x-kartu>
        </div>

        <div class="lg:col-span-12">
            <x-grafik-produksi :index="4" :data="$perJam" :target-total="$targetHarian ?: null" :keterangan="($mesinFilter?->name ?? 'Semua mesin').', '.Format::tanggalPendek($filter['tanggal']).($targetHarian > 0 ? '. Target harian: '.Format::angka($targetHarian).' pcs (6× Open).' : '.')" />
        </div>
    </div>

    @if ($bisaCatat)
        {{-- Modal 1: Stok Datang --}}
        @php $bukaStok = $formLama === 'stok'; @endphp
        <x-modal id="modal-stok" judul="1. Catat Stok Stay Spion Depan Datang" deskripsi="Input jumlah stok Stay Spion Depan yang datang sebelum dipasang ke jig." :buka="$bukaStok">
            <form method="POST" action="{{ route('produksi.stok.store') }}" class="grid grid-cols-2 gap-3.5" data-kirim-sekali>
                @csrf
                <input type="hidden" name="_form" value="stok">
                <x-bidang label="Produk" for="s-produk" name="product_id" class="col-span-2">
                    <select id="s-produk" name="product_id" required class="kolom">
                        @foreach ($daftarProduk as $prd)
                            <option value="{{ $prd->id }}" @selected((int) ($bukaStok ? old('product_id') : $produkUtama?->id) === $prd->id)>{{ $prd->sku }} — {{ $prd->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Tanggal Datang" for="s-tgl" name="received_date">
                    <input id="s-tgl" name="received_date" type="date" required value="{{ $bukaStok ? old('received_date') : today()->toDateString() }}" class="kolom angka">
                </x-bidang>
                <x-bidang label="Jumlah Datang (pcs)" for="s-qty" name="quantity">
                    <input id="s-qty" name="quantity" type="number" min="1" required placeholder="200" value="{{ $bukaStok ? old('quantity') : '' }}" class="kolom angka">
                </x-bidang>
                <x-bidang label="Catatan (opsional)" for="s-notes" name="notes" class="col-span-2">
                    <input id="s-notes" name="notes" type="text" maxlength="500" placeholder="Keterangan kedatangan stok…" value="{{ $bukaStok ? old('notes') : '' }}" class="kolom">
                </x-bidang>
                <div class="col-span-2 flex gap-2.5 pt-2">
                    <button type="button" data-tutup-modal class="tombol-garis flex-1">Batal</button>
                    <button type="submit" class="tombol-utama flex-1" data-label-sibuk="Menyimpan…">Simpan Stok</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal 2: Pasang Stay ke Jig (Masuk Mesin Gerek) --}}
        @php $bukaJig = $formLama === 'jig'; @endphp
        <x-modal id="modal-jig" judul="2. Pasang ke Jig (Masuk Mesin Gerek)" deskripsi="Ambil stok Stay Spion Depan yang tersedia, pasang ke jig, lalu mulai proses di Mesin Gerek." :buka="$bukaJig">
            <form method="POST" action="{{ route('produksi.jig.store') }}" class="grid grid-cols-2 gap-3.5" data-kirim-sekali>
                @csrf
                <input type="hidden" name="_form" value="jig">
                <x-bidang label="Pilih Batch Stok" for="j-stok" name="stok_masuk_id" class="col-span-2">
                    <select id="j-stok" name="stok_masuk_id" required class="kolom">
                        @foreach ($stokTersedia as $st)
                            <option value="{{ $st->id }}" @selected((int) ($bukaJig ? old('stok_masuk_id') : $stokTersedia->first()?->id) === $st->id)>
                                {{ $st->batch_code }} — {{ $st->product->name }} (Sisa: {{ $st->remaining_quantity }} pcs)
                            </option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Mesin Gerek" for="j-mesin" name="mesin_id" class="col-span-2">
                    <select id="j-mesin" name="mesin_id" required class="kolom">
                        @foreach ($mesinGerek as $mg)
                            <option value="{{ $mg->id }}">[{{ $mg->code }}] {{ $mg->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Jumlah di Jig (pcs)" for="j-qty" name="stay_quantity">
                    <input id="j-qty" name="stay_quantity" type="number" min="1" required placeholder="250" value="{{ $bukaJig ? old('stay_quantity') : '250' }}" class="kolom angka">
                </x-bidang>
                <x-bidang label="Kode Jig (opsional)" for="j-code" name="jig_code">
                    <input id="j-code" name="jig_code" type="text" maxlength="50" placeholder="Otomatis jika kosong" value="{{ $bukaJig ? old('jig_code') : '' }}" class="kolom angka">
                </x-bidang>
                <div class="col-span-2 flex gap-2.5 pt-2">
                    <button type="button" data-tutup-modal class="tombol-garis flex-1">Batal</button>
                    <button type="submit" class="tombol-utama flex-1" data-label-sibuk="Menyimpan…">Pasang ke Jig</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal 3: Masuk Mesin Open (Maks 6 Jig) --}}
        @php $bukaOpen = $formLama === 'open'; @endphp
        <x-modal id="modal-open" judul="3. Masukkan ke Mesin Open (Maks. 6 Jig)" deskripsi="Pilih maksimal 6 jig yang sudah selesai dari Mesin Gerek untuk masuk tahap Bilas dan Mesin Open." :buka="$bukaOpen">
            <form method="POST" action="{{ route('produksi.open.store') }}" class="space-y-3.5" data-kirim-sekali>
                @csrf
                <input type="hidden" name="_form" value="open">
                <x-bidang label="Mesin Open" for="o-mesin" name="mesin_id">
                    <select id="o-mesin" name="mesin_id" required class="kolom">
                        @foreach ($mesinOpen as $mo)
                            <option value="{{ $mo->id }}">[{{ $mo->code }}] {{ $mo->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Pilih Jig Siap Open (1–6 jig)" for="o-jigs" name="jig_ids">
                    <div class="max-h-48 space-y-1.5 overflow-y-auto rounded-xl border border-garis p-2.5">
                        @foreach ($jigsSiapOpen as $idx => $jg)
                            <label class="flex cursor-pointer items-center justify-between rounded-lg px-2.5 py-1.5 hover:bg-permukaan">
                                <span class="flex items-center gap-2 text-kecil">
                                    <input type="checkbox" name="jig_ids[]" value="{{ $jg->id }}" @checked($idx < ProsesOpen::MAX_JIGS) class="rounded border-garis text-sinyal">
                                    <span class="angka font-semibold">{{ $jg->jig_code }}</span>
                                    <span class="text-tinta-2">{{ $jg->product->name }}</span>
                                </span>
                                <span class="angka text-[12px] font-semibold text-tinta">{{ $jg->stay_quantity }} pcs</span>
                            </label>
                        @endforeach
                    </div>
                </x-bidang>
                <div class="flex gap-2.5 pt-2">
                    <button type="button" data-tutup-modal class="tombol-garis flex-1">Batal</button>
                    <button type="submit" class="tombol-utama flex-1" data-label-sibuk="Memproses…">Masuk Mesin Open</button>
                </div>
            </form>
        </x-modal>
        {{-- Modal 4: Audit / Koreksi Stok Datang (Admin / Supervisor) --}}
        @if ($bisaVerifikasi)
            <x-modal id="modal-audit-stok" judul="Audit Stok Datang" deskripsi="Periksa dan koreksi jumlah atau catatan stok masuk yang diinput operator.">
                <form method="POST" action="" data-audit-form class="grid grid-cols-2 gap-3.5" data-kirim-sekali>
                    @csrf
                    @method('PUT')
                    <div class="col-span-2 rounded-xl border border-garis bg-permukaan/60 px-3 py-2 text-kecil">
                        <span class="text-tinta-2">Batch Stok:</span>
                        <strong data-audit-batch-label class="angka ml-1 text-tinta">—</strong>
                    </div>
                    <x-bidang label="Tanggal Datang" for="a-tgl" name="received_date">
                        <input id="a-tgl" name="received_date" type="date" required class="kolom angka">
                    </x-bidang>
                    <x-bidang label="Jumlah Datang (pcs)" for="a-qty" name="quantity">
                        <input id="a-qty" name="quantity" type="number" min="1" required class="kolom angka">
                    </x-bidang>
                    <x-bidang label="Catatan Stok" for="a-notes" name="notes" class="col-span-2">
                        <input id="a-notes" name="notes" type="text" maxlength="500" class="kolom">
                    </x-bidang>
                    <x-bidang label="Catatan Audit (opsional)" for="a-audit" name="audit_notes" class="col-span-2">
                        <input id="a-audit" name="audit_notes" type="text" maxlength="500" placeholder="Alasan koreksi atau hasil cek fisik…" class="kolom">
                    </x-bidang>
                    <div class="col-span-2 flex gap-2.5 pt-2">
                        <button type="button" data-tutup-modal class="tombol-garis flex-1">Batal</button>
                        <button type="submit" class="tombol-utama flex-1" data-label-sibuk="Menyimpan…">Simpan Audit</button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endif
</x-layouts.app>
