@use('App\Enums\MachineProcessType')
@use('App\Enums\Role')
@use('App\Support\Format')
@php
    $bisaKelola = auth()->user()->hasRole(Role::Admin, Role::Supervisor);
    $formGagal = old('_form') === 'target';
    $mesinOpenDefault = $daftarMesin->firstWhere('process_type', MachineProcessType::Open)?->id ?? $daftarMesin->first()?->id;
@endphp
<x-layouts.app judul="Target Produksi" menu="target" :segar="null">
    <x-kepala-halaman judul="Target Produksi Harian" deskripsi="Standar target harian: 6× masuk Mesin Open × 6 jig × 250 pcs = 9.000 pcs Stay Spion Depan per hari." />

    <form method="GET" action="{{ route('target.index') }}" role="search" aria-label="Filter target" class="mb-5 flex flex-wrap items-center gap-2" data-kirim-otomatis>
        <input type="date" name="tanggal" aria-label="Tanggal Target" value="{{ $filter['tanggal'] }}" class="kolom-kecil angka">
        <select name="mesin_id" aria-label="Mesin" class="kolom-kecil">
            <option value="">Semua mesin</option>
            @foreach ($daftarMesin as $m)
                <option value="{{ $m->id }}" @selected($filter['mesin_id'] === $m->id)>[{{ $m->code }}] {{ $m->name }}</option>
            @endforeach
        </select>
        @if (array_filter($filter))
            <a href="{{ route('target.index') }}" class="text-kecil font-semibold text-sinyal hover:underline">Hapus filter</a>
        @endif
        <noscript><button type="submit" class="tombol-garis">Terapkan</button></noscript>
        @if ($bisaKelola)
            <button type="button" data-buka-modal="modal-target" class="tombol-utama ml-auto">
                <x-ikon name="plus" class="size-4" />
                Tambah Target
            </button>
        @endif
    </form>

    <x-kartu :index="1" judul="Daftar Target Produksi" :keterangan="$targets->total().' target terdaftar'">
        @if ($targets->isEmpty())
            <x-kosong pesan="Belum ada target produksi yang ditentukan untuk filter ini." tinggi="h-56" />
        @else
            <div class="-mx-5 overflow-x-auto">
                <table class="angka w-full min-w-[36rem] border-collapse text-left text-kecil">
                    <thead>
                        <tr class="border-b border-garis text-tinta-2">
                            <th class="py-2.5 pl-5 pr-3 font-medium">Tanggal</th>
                            <th class="px-3 py-2.5 font-medium">Mesin</th>
                            <th class="px-3 py-2.5 font-medium">Produk</th>
                            <th class="px-3 py-2.5 font-medium">Rincian Open &amp; Jig</th>
                            <th class="px-3 py-2.5 text-right font-medium">Target / Hari</th>
                            <th class="px-3 py-2.5 text-right font-medium">Capaian</th>
                            <th class="px-3 py-2.5 text-center font-medium">Dibuat Oleh</th>
                            @if ($bisaKelola)
                                <th class="py-2.5 pl-3 pr-5 text-right font-medium">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis">
                        @foreach ($targets as $t)
                            <tr>
                                <td class="whitespace-nowrap py-3 pl-5 pr-3 font-semibold">{{ Format::tanggalPendek($t->target_date) }} {{ $t->target_date->format('Y') }}</td>
                                <td class="px-3 py-3">
                                    <span class="font-semibold text-tinta">{{ $t->mesin->name }}</span>
                                    <span class="block text-[11px] text-tinta-2">{{ $t->mesin->code }}</span>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="font-medium text-tinta">{{ $t->product->name }}</span>
                                    <span class="block text-[11px] text-tinta-2">{{ $t->product->sku }}</span>
                                </td>
                                @php
                                    $kunciCapaian = $t->target_date->toDateString().'_'.$t->mesin_id.'_'.$t->product_id;
                                    $openSelesai = (int) ($openSelesaiPerTanggal[$kunciCapaian] ?? 0);
                                    $goodSelesai = (int) ($t->produksi_logs_sum_good_quantity ?? 0);
                                @endphp
                                <td class="px-3 py-3 text-tinta-2">
                                    <span class="font-semibold text-tinta">{{ $t->target_open_batches }}× Open</span>
                                    <span class="block text-[11px]">{{ $t->jigs_per_batch }} jig/open · {{ Format::angka($t->stay_per_jig) }} pcs/jig</span>
                                </td>
                                <td class="px-3 py-3 text-right font-extrabold text-sinyal">{{ Format::angka($t->target_quantity) }} pcs</td>
                                <td class="px-3 py-3 text-right">
                                    <span class="font-semibold {{ $openSelesai >= $t->target_open_batches ? 'text-andon-hijau' : 'text-tinta' }}">{{ $openSelesai }} / {{ $t->target_open_batches }}× Open</span>
                                    <span class="block text-[11px] text-tinta-2">{{ Format::angka($goodSelesai) }} pcs bagus</span>
                                </td>
                                <td class="px-3 py-3 text-center text-tinta-2">{{ $t->creator?->full_name ?? '-' }}</td>
                                @if ($bisaKelola)
                                    <td class="py-3 pl-3 pr-5 text-right">
                                        <form method="POST" action="{{ route('target.destroy', $t) }}" data-konfirmasi="Apakah Anda yakin ingin menghapus target ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus Target" aria-label="Hapus target" class="cursor-pointer rounded-lg p-1.5 text-tinta-2 hover:bg-andon-merah/10 hover:text-andon-merah">
                                                <x-ikon name="trash-2" class="size-4" />
                                            </button>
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
        <x-modal id="modal-target" judul="Buat Target Produksi Harian" deskripsi="Standar: 6× masuk Mesin Open × 6 jig × 250 pcs = 9.000 pcs/hari." :buka="$formGagal">
            <form method="POST" action="{{ route('target.store') }}" class="grid grid-cols-2 gap-3.5" data-kirim-sekali>
                @csrf
                <input type="hidden" name="_form" value="target">
                <x-bidang label="Mesin" for="t-mesin" name="mesin_id" class="col-span-2">
                    <select id="t-mesin" name="mesin_id" required class="kolom" @error('mesin_id') aria-invalid="true" @enderror>
                        @foreach ($daftarMesin as $m)
                            <option value="{{ $m->id }}" @selected((int) ($formGagal ? old('mesin_id') : $mesinOpenDefault) === $m->id)>[{{ $m->code }}] {{ $m->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Produk" for="t-produk" name="product_id" class="col-span-2">
                    <select id="t-produk" name="product_id" required class="kolom" @error('product_id') aria-invalid="true" @enderror>
                        @foreach ($daftarProduk as $prd)
                            <option value="{{ $prd->id }}" @selected((int) ($formGagal ? old('product_id') : $daftarProduk->first()?->id) === $prd->id)>{{ $prd->sku }} — {{ $prd->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Tanggal Target" for="t-tgl" name="target_date" class="col-span-2">
                    <input id="t-tgl" name="target_date" type="date" required value="{{ $formGagal ? old('target_date') : today()->toDateString() }}" class="kolom angka" @error('target_date') aria-invalid="true" @enderror>
                </x-bidang>
                <x-bidang label="Masuk Open / Hari" for="t-batches" name="target_open_batches">
                    <input id="t-batches" name="target_open_batches" type="number" min="1" max="100" required value="{{ $formGagal ? old('target_open_batches') : 6 }}" class="kolom angka" oninput="window.hitungTargetHarian && window.hitungTargetHarian()">
                </x-bidang>
                <x-bidang label="Jig per Open" for="t-jigs" name="jigs_per_batch">
                    <input id="t-jigs" name="jigs_per_batch" type="number" min="1" max="6" required value="{{ $formGagal ? old('jigs_per_batch') : 6 }}" class="kolom angka" oninput="window.hitungTargetHarian && window.hitungTargetHarian()">
                </x-bidang>
                <x-bidang label="Isi per Jig (pcs)" for="t-stay" name="stay_per_jig">
                    <input id="t-stay" name="stay_per_jig" type="number" min="1" max="10000" required value="{{ $formGagal ? old('stay_per_jig') : 250 }}" class="kolom angka" oninput="window.hitungTargetHarian && window.hitungTargetHarian()">
                </x-bidang>
                <x-bidang label="Total Target (pcs/hari)" for="t-qty" name="target_quantity">
                    <input id="t-qty" name="target_quantity" type="number" min="1" step="1" required value="{{ $formGagal ? old('target_quantity') : 9000 }}" class="kolom angka font-bold" @error('target_quantity') aria-invalid="true" @enderror>
                </x-bidang>
                <button type="submit" class="tombol-utama col-span-2 w-full" data-label-sibuk="Menyimpan Target…">
                    <x-ikon name="plus" class="size-4" />
                    Simpan Target
                </button>
            </form>
        </x-modal>
        <script>
            window.hitungTargetHarian = function () {
                const b = parseInt(document.getElementById('t-batches')?.value || '0', 10);
                const j = parseInt(document.getElementById('t-jigs')?.value || '0', 10);
                const s = parseInt(document.getElementById('t-stay')?.value || '0', 10);
                const qty = document.getElementById('t-qty');
                if (qty && b > 0 && j > 0 && s > 0) {
                    qty.value = b * j * s;
                }
            };
        </script>
    @endif
</x-layouts.app>
