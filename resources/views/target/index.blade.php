@use('App\Enums\Role')
@use('App\Support\Format')
@php
    $bisaKelola = auth()->user()->hasRole(Role::Admin, Role::Supervisor);
    $formGagal = old('_form') === 'target';
@endphp
<x-layouts.app judul="Target Produksi" menu="target" :segar="null">
    <x-kepala-halaman judul="Target Produksi" deskripsi="Atur dan pantau target kuantitas produksi per mesin, produk, shift, dan tanggal." />

    <form method="GET" action="{{ route('target.index') }}" role="search" aria-label="Filter target" class="mb-5 flex flex-wrap items-center gap-2" data-kirim-otomatis>
        <input type="date" name="tanggal" aria-label="Tanggal Target" value="{{ $filter['tanggal'] }}" class="kolom-kecil angka">
        <select name="mesin_id" aria-label="Mesin" class="kolom-kecil">
            <option value="">Semua mesin</option>
            @foreach ($daftarMesin as $m)
                <option value="{{ $m->id }}" @selected($filter['mesin_id'] === $m->id)>[{{ $m->code }}] {{ $m->name }}</option>
            @endforeach
        </select>
        <select name="shift_id" aria-label="Shift" class="kolom-kecil">
            <option value="">Semua shift</option>
            @foreach ($daftarShift as $s)
                <option value="{{ $s->id }}" @selected($filter['shift_id'] === $s->id)>{{ $s->name }}</option>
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
                            <th class="px-3 py-2.5 font-medium">Shift</th>
                            <th class="px-3 py-2.5 text-right font-medium">Target Qty</th>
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
                                <td class="px-3 py-3">{{ $t->shift->name }}</td>
                                <td class="px-3 py-3 text-right font-extrabold text-sinyal">{{ Format::angka($t->target_quantity) }} pcs</td>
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
        <x-modal id="modal-target" judul="Buat Target Produksi" deskripsi="Tentukan target output per mesin, produk, dan shift." :buka="$formGagal">
            <form method="POST" action="{{ route('target.store') }}" class="space-y-4" data-kirim-sekali>
                @csrf
                <input type="hidden" name="_form" value="target">
                <x-bidang label="Mesin" for="t-mesin" name="mesin_id">
                    <select id="t-mesin" name="mesin_id" required class="kolom" @error('mesin_id') aria-invalid="true" @enderror>
                        @foreach ($daftarMesin as $m)
                            <option value="{{ $m->id }}" @selected((int) old('mesin_id') === $m->id)>[{{ $m->code }}] {{ $m->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Produk" for="t-produk" name="product_id">
                    <select id="t-produk" name="product_id" required class="kolom" @error('product_id') aria-invalid="true" @enderror>
                        @foreach ($daftarProduk as $prd)
                            <option value="{{ $prd->id }}" @selected((int) old('product_id') === $prd->id)>{{ $prd->sku }} — {{ $prd->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Shift Kerja" for="t-shift" name="shift_id">
                    <select id="t-shift" name="shift_id" required class="kolom" @error('shift_id') aria-invalid="true" @enderror>
                        @foreach ($daftarShift as $s)
                            <option value="{{ $s->id }}" @selected((int) ($formGagal ? old('shift_id') : $daftarShift->first()?->id) === $s->id)>{{ $s->name }} ({{ $s->start_time }}-{{ $s->end_time }})</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Tanggal Rencana" for="t-tgl" name="target_date">
                    <input id="t-tgl" name="target_date" type="date" required value="{{ $formGagal ? old('target_date') : today()->toDateString() }}" class="kolom angka" @error('target_date') aria-invalid="true" @enderror>
                </x-bidang>
                <x-bidang label="Target Kuantitas (pcs)" for="t-qty" name="target_quantity">
                    <input id="t-qty" name="target_quantity" type="number" min="1" step="1" required value="{{ $formGagal ? old('target_quantity') : '' }}" placeholder="Contoh: 1000" class="kolom angka" @error('target_quantity') aria-invalid="true" @enderror>
                </x-bidang>
                <button type="submit" class="tombol-utama w-full" data-label-sibuk="Menyimpan Target…">
                    <x-ikon name="plus" class="size-4" />
                    Simpan Target
                </button>
            </form>
        </x-modal>
    @endif
</x-layouts.app>
