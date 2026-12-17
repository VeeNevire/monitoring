@use('App\Enums\MachineProcessType')
@use('App\Enums\Role')
@use('App\Support\Format')
@php
    $bisaKelola = auth()->user()->hasRole(Role::Admin, Role::Supervisor);
    $formGagal = old('_form') === 'target';
    $mesinOpenDefault = $daftarMesin->firstWhere('process_type', MachineProcessType::Open)?->id ?? $daftarMesin->first()?->id;
    $kelasKolom = fn (string $nama) => $formGagal && $errors->has($nama) ? 'form-control is-invalid' : 'form-control';
@endphp
<x-layouts.app judul="Target Produksi" menu="target" :segar="null">
    <x-kepala-halaman judul="Target Produksi Harian" deskripsi="Standar target harian: 6x masuk Mesin Open x 6 jig x 250 pcs = 9.000 pcs Stay Spion Depan per hari." />

    <form method="GET" action="{{ route('target.index') }}" role="search" aria-label="Filter target" class="row g-2 align-items-center mb-3" data-kirim-otomatis>
        <div class="col-auto">
            <input type="date" name="tanggal" aria-label="Tanggal target" value="{{ $filter['tanggal'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-auto">
            <select name="mesin_id" aria-label="Mesin" class="form-select form-select-sm">
                <option value="">Semua mesin</option>
                @foreach ($daftarMesin as $m)
                    <option value="{{ $m->id }}" @selected($filter['mesin_id'] === $m->id)>[{{ $m->code }}] {{ $m->name }}</option>
                @endforeach
            </select>
        </div>
        @if (array_filter($filter))
            <div class="col-auto"><a href="{{ route('target.index') }}" class="small">Hapus filter</a></div>
        @endif
        <noscript><div class="col-auto"><button type="submit" class="btn btn-sm btn-secondary">Terapkan</button></div></noscript>
        @if ($bisaKelola)
            <div class="col-auto ms-auto">
                <button type="button" class="btn btn-sm btn-primary" data-buka-modal="modal-target">+ Tambah Target</button>
            </div>
        @endif
    </form>

    <x-kartu judul="Daftar Target Produksi" :keterangan="$targets->total().' target terdaftar'">
        @if ($targets->isEmpty())
            <x-kosong pesan="Belum ada target produksi untuk filter ini." />
        @else
            <div class="table-responsive">
                <table class="table table-sm table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Mesin</th>
                            <th>Produk</th>
                            <th>Rincian Open &amp; Jig</th>
                            <th class="text-end">Target / Hari</th>
                            <th class="text-end">Capaian</th>
                            <th>Dibuat Oleh</th>
                            @if ($bisaKelola)
                                <th class="text-end">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($targets as $t)
                            @php
                                $kunciCapaian = $t->target_date->toDateString().'_'.$t->mesin_id.'_'.$t->product_id;
                                $openSelesai = (int) ($openSelesaiPerTanggal[$kunciCapaian] ?? 0);
                                $goodSelesai = (int) ($t->produksi_logs_sum_good_quantity ?? 0);
                            @endphp
                            <tr>
                                <td class="text-nowrap">{{ Format::tanggalPendek($t->target_date) }} {{ $t->target_date->format('Y') }}</td>
                                <td>{{ $t->mesin->name }}<div class="small text-muted">{{ $t->mesin->code }}</div></td>
                                <td>{{ $t->product->name }}<div class="small text-muted">{{ $t->product->sku }}</div></td>
                                <td>
                                    {{ $t->target_open_batches }}x Open
                                    <div class="small text-muted">{{ $t->jigs_per_batch }} jig/open, {{ Format::angka($t->stay_per_jig) }} pcs/jig</div>
                                </td>
                                <td class="text-end fw-bold">{{ Format::angka($t->target_quantity) }} pcs</td>
                                <td class="text-end">
                                    <span class="{{ $openSelesai >= $t->target_open_batches ? 'text-success fw-bold' : '' }}">{{ $openSelesai }} / {{ $t->target_open_batches }}x Open</span>
                                    <div class="small text-muted">{{ Format::angka($goodSelesai) }} pcs bagus</div>
                                </td>
                                <td>{{ $t->creator?->full_name ?? '-' }}</td>
                                @if ($bisaKelola)
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('target.destroy', $t) }}" data-konfirmasi="Apakah Anda yakin ingin menghapus target ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.paginasi', ['paginator' => $targets])
        @endif
    </x-kartu>

    @if ($bisaKelola)
        <x-modal id="modal-target" judul="Buat Target Produksi Harian" deskripsi="Standar: 6x masuk Mesin Open x 6 jig x 250 pcs = 9.000 pcs/hari." :buka="$formGagal">
            <form method="POST" action="{{ route('target.store') }}" data-kirim-sekali data-hitung-target>
                @csrf
                <input type="hidden" name="_form" value="target">
                <x-bidang label="Mesin" for="t-mesin" name="mesin_id">
                    <select id="t-mesin" name="mesin_id" required class="form-select">
                        @foreach ($daftarMesin as $m)
                            <option value="{{ $m->id }}" @selected((int) ($formGagal ? old('mesin_id') : $mesinOpenDefault) === $m->id)>[{{ $m->code }}] {{ $m->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Produk" for="t-produk" name="product_id">
                    <select id="t-produk" name="product_id" required class="form-select">
                        @foreach ($daftarProduk as $prd)
                            <option value="{{ $prd->id }}" @selected((int) ($formGagal ? old('product_id') : $daftarProduk->first()?->id) === $prd->id)>{{ $prd->sku }} - {{ $prd->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Tanggal target" for="t-tgl" name="target_date">
                    <input id="t-tgl" name="target_date" type="date" required value="{{ $formGagal ? old('target_date') : today()->toDateString() }}" class="{{ $kelasKolom('target_date') }}">
                </x-bidang>
                <div class="row">
                    <x-bidang label="Masuk Open / hari" for="t-batches" name="target_open_batches" class="col-6">
                        <input id="t-batches" name="target_open_batches" type="number" min="1" max="100" required value="{{ $formGagal ? old('target_open_batches') : 6 }}" class="{{ $kelasKolom('target_open_batches') }}" data-faktor-target>
                    </x-bidang>
                    <x-bidang label="Jig per Open" for="t-jigs" name="jigs_per_batch" class="col-6">
                        <input id="t-jigs" name="jigs_per_batch" type="number" min="1" max="6" required value="{{ $formGagal ? old('jigs_per_batch') : 6 }}" class="{{ $kelasKolom('jigs_per_batch') }}" data-faktor-target>
                    </x-bidang>
                    <x-bidang label="Isi per jig (pcs)" for="t-stay" name="stay_per_jig" class="col-6">
                        <input id="t-stay" name="stay_per_jig" type="number" min="1" max="10000" required value="{{ $formGagal ? old('stay_per_jig') : 250 }}" class="{{ $kelasKolom('stay_per_jig') }}" data-faktor-target>
                    </x-bidang>
                    <x-bidang label="Total target (pcs/hari)" for="t-qty" name="target_quantity" class="col-6">
                        <input id="t-qty" name="target_quantity" type="number" min="1" step="1" required value="{{ $formGagal ? old('target_quantity') : 9000 }}" class="{{ $kelasKolom('target_quantity') }} fw-bold" data-total-target>
                    </x-bidang>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" data-label-sibuk="Menyimpan...">Simpan Target</button>
                </div>
            </form>
        </x-modal>
    @endif
</x-layouts.app>
