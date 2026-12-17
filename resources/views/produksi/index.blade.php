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
    <x-kepala-halaman judul="Produksi Cat Stay Spion Depan" deskripsi="Alur kerja dari stok datang, Mesin Gerek, Mesin Open (maks. 6 jig), sampai selesai pada suhu 200°C." />

    {{-- Ringkasan alur --}}
    <div class="row g-2 mb-3">
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between"><strong class="small">1. Stok Datang</strong><span class="badge text-bg-secondary">{{ Format::angka($stokTersedia->sum('remaining_quantity')) }} pcs</span></div>
                    <small class="text-muted">Catat stok {{ $produkUtama?->name ?? 'Stay Spion Depan' }} yang masuk sebelum dipasang ke jig.</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between"><strong class="small">2. Mesin Gerek</strong><span class="badge text-bg-primary">{{ $jigsInGerek->count() }} jig</span></div>
                    <small class="text-muted">Pasang ke jig, ACL 5 menit, bilas, air plating, bilas, masuk ke cat.</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between"><strong class="small">3. Mesin Open</strong><span class="badge text-bg-warning">{{ $jigsSiapOpen->count() }} siap, {{ $openBatches->where('stage', '!=', OpenStage::Suhu200Selesai)->count() }} proses</span></div>
                    <small class="text-muted">Bilas, open (maks. 6 jig), panaskan sampai 200°C.</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between"><strong class="small">4. Selesai &amp; Verifikasi</strong><span class="badge text-bg-success">{{ Format::angka($totalBagus) }} bagus</span></div>
                    <small class="text-muted">Supervisor / Admin memverifikasi hasil bagus dan reject.</small>
                </div>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('produksi.index') }}" role="search" aria-label="Filter log produksi" class="row g-2 align-items-center mb-3" data-kirim-otomatis>
        <div class="col-auto">
            <input type="date" name="tanggal" aria-label="Tanggal" value="{{ $filter['tanggal'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-auto">
            <select name="mesin_id" aria-label="Mesin" class="form-select form-select-sm">
                <option value="">Semua mesin</option>
                @foreach ($daftarMesin as $m)
                    <option value="{{ $m->id }}" @selected($filter['mesin_id'] === $m->id)>[{{ $m->code }}] {{ $m->name }}</option>
                @endforeach
            </select>
        </div>
        <noscript><div class="col-auto"><button type="submit" class="btn btn-sm btn-secondary">Terapkan</button></div></noscript>
        @if ($bisaCatat)
            <div class="col-auto ms-auto d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" data-buka-modal="modal-stok">+ Catat Stok Datang</button>
                <button type="button" class="btn btn-sm btn-outline-primary" data-buka-modal="modal-jig" @disabled($stokTersedia->isEmpty())>+ Pasang ke Jig</button>
                <button type="button" class="btn btn-sm btn-primary" data-buka-modal="modal-open" @disabled($jigsSiapOpen->isEmpty())>+ Masuk Mesin Open ({{ $jigsSiapOpen->count() }} siap)</button>
            </div>
        @endif
    </form>

    <div class="row g-3">
        {{-- 1. Stok datang --}}
        <div class="col-lg-5">
            <x-kartu judul="1. Stok Datang" :keterangan="$stokMasuk->count().' catatan stok masuk terakhir'">
                @if ($stokMasuk->isEmpty())
                    <x-kosong pesan="Belum ada stok datang. Klik Catat Stok Datang di atas." />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Batch &amp; Tanggal</th>
                                    <th class="text-end">Datang</th>
                                    <th class="text-end">Sisa</th>
                                    @if ($bisaCatat)
                                        <th class="text-end">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($stokMasuk as $s)
                                    <tr>
                                        <td>
                                            <strong>{{ $s->batch_code }}</strong>
                                            @if ($s->audited_at)
                                                <span class="badge text-bg-success" title="Diaudit {{ $s->auditor?->full_name }} ({{ Format::tanggalPendek($s->audited_at) }})">Diaudit</span>
                                            @else
                                                <span class="badge text-bg-light border">Belum audit</span>
                                            @endif
                                            <div class="small text-muted">{{ $s->product->name }}, {{ Format::tanggalPendek($s->received_date) }}</div>
                                        </td>
                                        <td class="text-end text-nowrap">{{ Format::angka($s->quantity) }} pcs</td>
                                        <td class="text-end text-nowrap fw-bold {{ $s->remaining_quantity > 0 ? 'text-primary' : 'text-muted' }}">{{ Format::angka($s->remaining_quantity) }} pcs</td>
                                        @if ($bisaCatat)
                                            <td class="text-end text-nowrap">
                                                @if ($bisaVerifikasi)
                                                    <button type="button" class="btn btn-sm btn-outline-secondary"
                                                        data-buka-modal="modal-audit-stok"
                                                        data-audit-action="{{ route('produksi.stok.audit', $s) }}"
                                                        data-audit-batch="{{ $s->batch_code }}"
                                                        data-audit-date="{{ $s->received_date->toDateString() }}"
                                                        data-audit-qty="{{ $s->quantity }}"
                                                        data-audit-notes="{{ $s->notes ?? '' }}"
                                                        data-audit-catatan="{{ $s->audit_notes ?? '' }}">Audit</button>
                                                @endif
                                                @if ($s->remaining_quantity > 0)
                                                    <button type="button" class="btn btn-sm btn-outline-primary" data-buka-modal="modal-jig" data-stok-id="{{ $s->id }}">Pasang ke Jig</button>
                                                @elseif (! $bisaVerifikasi)
                                                    <small class="text-muted">Habis</small>
                                                @endif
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

        {{-- 2. Mesin Gerek --}}
        <div class="col-lg-7">
            <x-kartu judul="2. Proses Mesin Gerek (per jig)" :keterangan="$jigsInGerek->count().' jig sedang diproses'">
                @if ($jigsInGerek->isEmpty())
                    <x-kosong pesan="Tidak ada jig di Mesin Gerek. Pilih Pasang ke Jig pada stok yang tersedia." />
                @else
                    @foreach ($jigsInGerek as $jig)
                        <div class="border rounded p-2 mb-2">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <strong>{{ $jig->jig_code }}</strong>
                                    <span class="badge text-bg-light border">{{ $jig->stay_quantity }} pcs {{ $jig->product->name }}</span>
                                    <div class="small text-muted">{{ $jig->mesin->name }}, dari stok {{ $jig->stokMasuk->batch_code }}</div>
                                </div>
                                @if ($bisaCatat && $jig->stage->nextActionLabel())
                                    <form method="POST" action="{{ route('produksi.gerek.advance', $jig) }}" data-kirim-sekali>
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary">{{ $jig->stage->nextActionLabel() }}</button>
                                    </form>
                                @endif
                            </div>
                            <div class="d-flex flex-wrap gap-1 mt-2">
                                @foreach ($gerekTahap as $tahap)
                                    @php
                                        $aktif = $jig->stage === $tahap;
                                        $lewat = $jig->stage->stepNumber() > $tahap->stepNumber();
                                    @endphp
                                    <span @class([
                                        'badge',
                                        'text-bg-primary' => $aktif,
                                        'text-bg-success' => $lewat,
                                        'text-bg-light border' => ! $aktif && ! $lewat,
                                    ])>{{ $tahap->label() }}</span>
                                @endforeach
                            </div>
                            @if ($jig->stage === GerekStage::Acl5Menit && $jig->acl_started_at)
                                <div class="small text-primary mt-1">Mulai ACL pukul {{ Format::jamMenit($jig->acl_started_at) }} (standar 5 menit)</div>
                            @endif
                        </div>
                    @endforeach
                @endif
            </x-kartu>
        </div>
    </div>

    {{-- 3. Mesin Open --}}
    <x-kartu judul="3. Proses Mesin Open (bilas, open maks. 6 jig, 200°C selesai)" :keterangan="$jigsSiapOpen->count().' jig siap masuk Mesin Open'">
        @if ($bisaCatat && $jigsSiapOpen->isNotEmpty())
            <x-slot:aksi>
                <button type="button" class="btn btn-sm btn-primary" data-buka-modal="modal-open">Masukkan ke Mesin Open ({{ $jigsSiapOpen->count() }} siap)</button>
            </x-slot:aksi>
        @endif

        @if ($jigsSiapOpen->isNotEmpty())
            <div class="alert alert-info py-2 small">
                <strong>Jig selesai dari Mesin Gerek ({{ $jigsSiapOpen->count() }} jig):</strong>
                {{ $jigsSiapOpen->map(fn ($j) => "{$j->jig_code} ({$j->stay_quantity} pcs)")->implode(', ') }}
            </div>
        @endif

        @if ($openBatches->isEmpty())
            <x-kosong pesan="Belum ada batch di Mesin Open untuk tanggal ini." />
        @else
            <div class="row g-2">
                @foreach ($openBatches as $batch)
                    <div class="col-md-6">
                        <div class="border rounded p-2 h-100">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <strong>{{ $batch->batch_code }}</strong>
                                    <span class="badge {{ $batch->stage === OpenStage::Suhu200Selesai ? 'text-bg-success' : 'text-bg-warning' }}">{{ $batch->stage->label() }}</span>
                                    <div class="small text-muted">
                                        {{ $batch->mesin->name }}, {{ $batch->product->name }},
                                        <strong class="text-body">{{ $batch->jig_count }}/{{ ProsesOpen::MAX_JIGS }} jig ({{ $batch->total_stay }} pcs)</strong>
                                    </div>
                                </div>
                                @if ($batch->stage === OpenStage::Suhu200Selesai)
                                    <span class="small text-success fw-bold">{{ $batch->temperature_celsius }}°C, {{ $batch->good_quantity }} bagus / {{ $batch->reject_quantity }} reject</span>
                                @endif
                            </div>
                            <div class="d-flex flex-wrap gap-1 mt-2">
                                @foreach ($batch->jigs as $bj)
                                    <span class="badge text-bg-light border">{{ $bj->jig_code }} ({{ $bj->stay_quantity }})</span>
                                @endforeach
                            </div>

                            @if ($bisaCatat && $batch->stage === OpenStage::BilasOpen)
                                <form method="POST" action="{{ route('produksi.open.advance', $batch) }}" class="mt-2" data-kirim-sekali>
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-primary">{{ $batch->stage->nextActionLabel() }}</button>
                                </form>
                            @elseif ($bisaCatat && $batch->stage === OpenStage::OpenProses)
                                <form method="POST" action="{{ route('produksi.open.advance', $batch) }}" class="row g-2 mt-1 border-top pt-2" data-kirim-sekali>
                                    @csrf
                                    <div class="col-4">
                                        <label class="form-label small mb-0" for="suhu-{{ $batch->id }}">Suhu (°C)</label>
                                        <input id="suhu-{{ $batch->id }}" type="number" name="temperature_celsius" min="200" max="500" value="200" required class="form-control form-control-sm">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small mb-0" for="bagus-{{ $batch->id }}">Bagus</label>
                                        <input id="bagus-{{ $batch->id }}" type="number" name="good_quantity" min="0" max="{{ $batch->total_stay }}" value="{{ $batch->total_stay }}" required class="form-control form-control-sm">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small mb-0" for="reject-{{ $batch->id }}">Reject</label>
                                        <input id="reject-{{ $batch->id }}" type="number" name="reject_quantity" min="0" max="{{ $batch->total_stay }}" value="0" required class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-sm btn-success w-100">Capai 200°C &amp; Selesai Produksi</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-kartu>

    {{-- 4. Hasil & verifikasi --}}
    <x-kartu judul="4. Hasil Selesai (200°C) & Verifikasi" :keterangan="$logs->count().' catatan hasil selesai'">
        @if ($logs->isEmpty())
            <x-kosong pesan="Belum ada hasil produksi selesai 200°C untuk tanggal ini." />
        @else
            <div class="table-responsive">
                <table class="table table-sm table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Batch Open</th>
                            <th>Mesin</th>
                            <th>Produk</th>
                            <th>Operator</th>
                            <th class="text-end">Bagus</th>
                            <th class="text-end">Reject</th>
                            <th class="text-end">Total</th>
                            <th class="text-center">Status</th>
                            @if ($bisaVerifikasi)
                                <th class="text-end">Verifikasi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $p)
                            <tr>
                                <td class="text-nowrap">{{ Format::tanggalPendek($p->production_date) }}, {{ Format::jamMenit($p->created_at) }}</td>
                                <td>{{ $p->openBatch?->batch_code ?? '-' }}</td>
                                <td>{{ $p->mesin->name }}</td>
                                <td>{{ $p->product->name }}</td>
                                <td>{{ $p->operator?->full_name ?? '-' }}</td>
                                <td class="text-end text-success">{{ Format::angka($p->good_quantity) }}</td>
                                <td class="text-end text-danger">{{ Format::angka($p->reject_quantity) }}</td>
                                <td class="text-end fw-bold">{{ Format::angka($p->total_quantity) }}</td>
                                <td class="text-center" @if ($p->notes) title="{{ $p->notes }}" @endif>@include('partials.status-produksi', ['status' => $p->status])</td>
                                @if ($bisaVerifikasi)
                                    <td class="text-end text-nowrap">
                                        @if ($p->status === ProduksiStatus::Pending)
                                            @foreach ([[ProduksiStatus::Verified, 'Verifikasi', 'btn-success'], [ProduksiStatus::Rejected, 'Tolak', 'btn-danger']] as [$status, $label, $warna])
                                                <form method="POST" action="{{ route('produksi.verify', $p) }}" class="d-inline" data-kirim-sekali>
                                                    @csrf
                                                    <input type="hidden" name="status" value="{{ $status->value }}">
                                                    <button type="submit" class="btn btn-sm {{ $warna }}">{{ $label }}</button>
                                                </form>
                                            @endforeach
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="fw-bold">
                        <tr>
                            <td colspan="5">Total</td>
                            <td class="text-end text-success">{{ Format::angka($totalBagus) }}</td>
                            <td class="text-end text-danger">{{ Format::angka($totalReject) }}</td>
                            <td class="text-end">{{ Format::angka($totalHasil) }}</td>
                            <td colspan="{{ $bisaVerifikasi ? 2 : 1 }}"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-kartu>

    <x-grafik-produksi :data="$perJam" :target-total="$targetHarian ?: null" :keterangan="($mesinFilter?->name ?? 'Semua mesin').', '.Format::tanggalPendek($filter['tanggal']).($targetHarian > 0 ? '. Target harian: '.Format::angka($targetHarian).' pcs (6x Open).' : '.')" />

    @if ($bisaCatat)
        {{-- Modal 1: stok datang --}}
        @php $bukaStok = $formLama === 'stok'; @endphp
        <x-modal id="modal-stok" judul="Catat Stok Datang" deskripsi="Jumlah stok Stay Spion Depan yang datang sebelum dipasang ke jig." :buka="$bukaStok">
            <form method="POST" action="{{ route('produksi.stok.store') }}" data-kirim-sekali>
                @csrf
                <input type="hidden" name="_form" value="stok">
                <x-bidang label="Produk" for="s-produk" name="product_id">
                    <select id="s-produk" name="product_id" required class="form-select">
                        @foreach ($daftarProduk as $prd)
                            <option value="{{ $prd->id }}" @selected((int) ($bukaStok ? old('product_id') : $produkUtama?->id) === $prd->id)>{{ $prd->sku }} - {{ $prd->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <div class="row">
                    <x-bidang label="Tanggal datang" for="s-tgl" name="received_date" class="col-6">
                        <input id="s-tgl" name="received_date" type="date" required value="{{ $bukaStok ? old('received_date') : today()->toDateString() }}" @class(['form-control', 'is-invalid' => $bukaStok && $errors->has('received_date')])>
                    </x-bidang>
                    <x-bidang label="Jumlah datang (pcs)" for="s-qty" name="quantity" class="col-6">
                        <input id="s-qty" name="quantity" type="number" min="1" required placeholder="200" value="{{ $bukaStok ? old('quantity') : '' }}" @class(['form-control', 'is-invalid' => $bukaStok && $errors->has('quantity')])>
                    </x-bidang>
                </div>
                <x-bidang label="Catatan (opsional)" for="s-notes" name="notes">
                    <input id="s-notes" name="notes" type="text" maxlength="500" value="{{ $bukaStok ? old('notes') : '' }}" class="form-control">
                </x-bidang>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" data-label-sibuk="Menyimpan...">Simpan Stok</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal 2: pasang ke jig --}}
        @php $bukaJig = $formLama === 'jig'; @endphp
        <x-modal id="modal-jig" judul="Pasang ke Jig (Mesin Gerek)" deskripsi="Ambil stok yang tersedia, pasang ke jig, lalu mulai proses di Mesin Gerek." :buka="$bukaJig">
            <form method="POST" action="{{ route('produksi.jig.store') }}" data-kirim-sekali>
                @csrf
                <input type="hidden" name="_form" value="jig">
                <x-bidang label="Batch stok" for="j-stok" name="stok_masuk_id">
                    <select id="j-stok" name="stok_masuk_id" required class="form-select">
                        @foreach ($stokTersedia as $st)
                            <option value="{{ $st->id }}" @selected((int) ($bukaJig ? old('stok_masuk_id') : $stokTersedia->first()?->id) === $st->id)>
                                {{ $st->batch_code }} - {{ $st->product->name }} (sisa {{ $st->remaining_quantity }} pcs)
                            </option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Mesin Gerek" for="j-mesin" name="mesin_id">
                    <select id="j-mesin" name="mesin_id" required class="form-select">
                        @foreach ($mesinGerek as $mg)
                            <option value="{{ $mg->id }}">[{{ $mg->code }}] {{ $mg->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <div class="row">
                    <x-bidang label="Jumlah di jig (pcs)" for="j-qty" name="stay_quantity" class="col-6">
                        <input id="j-qty" name="stay_quantity" type="number" min="1" required value="{{ $bukaJig ? old('stay_quantity') : '250' }}" @class(['form-control', 'is-invalid' => $bukaJig && $errors->has('stay_quantity')])>
                    </x-bidang>
                    <x-bidang label="Kode jig (opsional)" for="j-code" name="jig_code" class="col-6">
                        <input id="j-code" name="jig_code" type="text" maxlength="50" placeholder="Otomatis jika kosong" value="{{ $bukaJig ? old('jig_code') : '' }}" class="form-control">
                    </x-bidang>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" data-label-sibuk="Menyimpan...">Pasang ke Jig</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal 3: masuk Mesin Open --}}
        @php $bukaOpen = $formLama === 'open'; @endphp
        <x-modal id="modal-open" judul="Masukkan ke Mesin Open" deskripsi="Pilih maksimal 6 jig yang sudah selesai dari Mesin Gerek." :buka="$bukaOpen">
            <form method="POST" action="{{ route('produksi.open.store') }}" data-kirim-sekali>
                @csrf
                <input type="hidden" name="_form" value="open">
                <x-bidang label="Mesin Open" for="o-mesin" name="mesin_id">
                    <select id="o-mesin" name="mesin_id" required class="form-select">
                        @foreach ($mesinOpen as $mo)
                            <option value="{{ $mo->id }}">[{{ $mo->code }}] {{ $mo->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Jig siap open (1-6 jig)" for="o-jigs" name="jig_ids">
                    <div class="border rounded p-2" style="max-height: 200px; overflow-y: auto">
                        @foreach ($jigsSiapOpen as $idx => $jg)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="jig_ids[]" value="{{ $jg->id }}" id="{{ $idx === 0 ? 'o-jigs' : 'o-jig-'.$jg->id }}" @checked($idx < ProsesOpen::MAX_JIGS)>
                                <label class="form-check-label" for="{{ $idx === 0 ? 'o-jigs' : 'o-jig-'.$jg->id }}">
                                    {{ $jg->jig_code }} - {{ $jg->product->name }} ({{ $jg->stay_quantity }} pcs)
                                </label>
                            </div>
                        @endforeach
                    </div>
                </x-bidang>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" data-label-sibuk="Memproses...">Masuk Mesin Open</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal 4: audit stok (Admin / Supervisor) --}}
        @if ($bisaVerifikasi)
            <x-modal id="modal-audit-stok" judul="Audit Stok Datang" deskripsi="Periksa dan koreksi jumlah atau catatan stok masuk dari operator.">
                <form method="POST" action="" data-audit-form data-kirim-sekali>
                    @csrf
                    @method('PUT')
                    <p class="mb-2">Batch stok: <strong data-audit-batch-label>-</strong></p>
                    <div class="row">
                        <x-bidang label="Tanggal datang" for="a-tgl" name="received_date" class="col-6">
                            <input id="a-tgl" name="received_date" type="date" required class="form-control">
                        </x-bidang>
                        <x-bidang label="Jumlah datang (pcs)" for="a-qty" name="quantity" class="col-6">
                            <input id="a-qty" name="quantity" type="number" min="1" required class="form-control">
                        </x-bidang>
                    </div>
                    <x-bidang label="Catatan stok" for="a-notes" name="notes">
                        <input id="a-notes" name="notes" type="text" maxlength="500" class="form-control">
                    </x-bidang>
                    <x-bidang label="Catatan audit (opsional)" for="a-audit" name="audit_notes">
                        <input id="a-audit" name="audit_notes" type="text" maxlength="500" placeholder="Alasan koreksi atau hasil cek fisik" class="form-control">
                    </x-bidang>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" data-label-sibuk="Menyimpan...">Simpan Audit</button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endif
</x-layouts.app>
