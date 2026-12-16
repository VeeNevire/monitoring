@use('App\Enums\ProduksiStatus')
@use('App\Enums\Role')
@use('App\Support\Format')
@php
    $pengguna = auth()->user();
    $bisaCatat = $pengguna->hasRole(Role::Operator, Role::Admin, Role::Supervisor);
    $bisaVerifikasi = $pengguna->hasRole(Role::Admin, Role::Supervisor);
    $formGagal = old('_form') === 'produksi';
    $totalBagus = $logs->sum('good_quantity');
    $totalReject = $logs->sum('reject_quantity');
    $totalHasil = $logs->sum('total_quantity');
@endphp
<x-layouts.app judul="Produksi" menu="produksi" :segar="8">
    <x-kepala-halaman judul="Produksi" deskripsi="Catat hasil produksi aktual dan reject, lalu bandingkan dengan target rencana." />

    <form method="GET" action="{{ route('produksi.index') }}" role="search" aria-label="Filter log produksi" class="mb-5 flex flex-wrap items-center gap-2" data-kirim-otomatis>
        <input type="date" name="tanggal" aria-label="Tanggal" value="{{ $filter['tanggal'] }}" class="kolom-kecil angka">
        <select name="shift" aria-label="Shift" class="kolom-kecil">
            <option value="">Semua shift</option>
            @foreach ($daftarShift as $s)
                <option value="{{ $s->id }}" @selected($filter['shift'] === $s->id)>{{ $s->name }} ({{ $s->start_time }}-{{ $s->end_time }})</option>
            @endforeach
        </select>
        <select name="mesin_id" aria-label="Mesin" class="kolom-kecil">
            <option value="">Semua mesin</option>
            @foreach ($daftarMesin as $m)
                <option value="{{ $m->id }}" @selected($filter['mesin_id'] === $m->id)>[{{ $m->code }}] {{ $m->name }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="tombol-garis">Terapkan</button></noscript>
        @if ($bisaCatat)
            <button type="button" data-buka-modal="modal-produksi" class="tombol-utama ml-auto">
                <x-ikon name="plus" class="size-4" />
                Catat Produksi
            </button>
        @endif
    </form>

    <div id="segar-produksi" data-segar class="grid gap-4 lg:grid-cols-12">
        <div class="lg:col-span-12">
            <x-grafik-produksi :index="0" :data="$perJam" :keterangan="($mesinFilter?->name ?? 'Semua mesin').', '.Format::tanggalPendek($filter['tanggal']).'.'" />
        </div>
        <div class="lg:col-span-12">
            <x-kartu :index="2" judul="Log produksi" :keterangan="$logs->count().' catatan produksi'">
                @if ($logs->isEmpty())
                    <x-kosong pesan="Belum ada produksi tercatat untuk filter ini." tinggi="h-40" />
                @else
                    <div class="-mx-5 overflow-x-auto">
                        <table class="angka w-full min-w-[42rem] border-collapse text-left text-kecil">
                            <thead>
                                <tr class="border-b border-garis text-tinta-2">
                                    <th scope="col" class="py-2.5 pl-5 pr-3 font-medium">Tanggal</th>
                                    <th scope="col" class="px-3 py-2.5 font-medium">Mesin</th>
                                    <th scope="col" class="px-3 py-2.5 font-medium">Produk</th>
                                    <th scope="col" class="px-3 py-2.5 font-medium">Shift</th>
                                    <th scope="col" class="px-3 py-2.5 font-medium">Operator</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Bagus (Good)</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Reject</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Total</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">Reject %</th>
                                    <th scope="col" class="px-3 py-2.5 text-center font-medium">Status</th>
                                    @if ($bisaVerifikasi)
                                        <th scope="col" class="py-2.5 pl-3 pr-5 text-right font-medium">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-garis">
                                @foreach ($logs as $p)
                                    <tr>
                                        <td class="whitespace-nowrap py-3 pl-5 pr-3">{{ Format::tanggalPendek($p->production_date) }}, {{ Format::jamMenit($p->created_at) }}</td>
                                        <td class="px-3 py-3 font-semibold">{{ $p->mesin->name }}</td>
                                        <td class="px-3 py-3 text-tinta-2">{{ $p->product->name }}</td>
                                        <td class="px-3 py-3">{{ $p->shift->name }}</td>
                                        <td class="px-3 py-3 text-tinta-2">{{ $p->operator?->full_name ?? '—' }}</td>
                                        <td class="px-3 py-3 text-right font-semibold text-andon-hijau">{{ Format::angka($p->good_quantity) }}</td>
                                        <td class="px-3 py-3 text-right text-andon-merah">{{ Format::angka($p->reject_quantity) }}</td>
                                        <td class="px-3 py-3 text-right font-bold">{{ Format::angka($p->total_quantity) }}</td>
                                        <td class="px-3 py-3 text-right">{{ $p->total_quantity ? Format::persen($p->reject_quantity / $p->total_quantity) : '0,0%' }}</td>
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
                                    <td class="px-3 py-3 text-right">{{ $totalHasil ? Format::persen($totalReject / $totalHasil) : '0,0%' }}</td>
                                    <td colspan="{{ $bisaVerifikasi ? 2 : 1 }}"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </x-kartu>
        </div>
    </div>

    @if ($bisaCatat)
        <x-modal id="modal-produksi" judul="Catat Hasil Produksi" deskripsi="Input data produksi aktual dan reject per mesin dan produk." :buka="$formGagal">
            <form method="POST" action="{{ route('produksi.store') }}" class="grid grid-cols-2 gap-3.5" data-kirim-sekali data-hitung-total>
                @csrf
                <input type="hidden" name="_form" value="produksi">
                <x-bidang label="Mesin" for="p-mesin" name="mesin_id" class="col-span-2">
                    <select id="p-mesin" name="mesin_id" required class="kolom" @error('mesin_id') aria-invalid="true" @enderror>
                        <option value="">Pilih mesin</option>
                        @foreach ($daftarMesin as $m)
                            <option value="{{ $m->id }}" @selected((int) ($formGagal ? old('mesin_id') : ($filter['mesin_id'] ?? $daftarMesin->first()?->id)) === $m->id)>[{{ $m->code }}] {{ $m->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Produk" for="p-produk" name="product_id" class="col-span-2">
                    <select id="p-produk" name="product_id" required class="kolom" @error('product_id') aria-invalid="true" @enderror>
                        <option value="">Pilih produk</option>
                        @foreach ($daftarProduk as $prd)
                            <option value="{{ $prd->id }}" @selected((int) ($formGagal ? old('product_id') : $daftarProduk->first()?->id) === $prd->id)>{{ $prd->sku }} — {{ $prd->name }} ({{ $prd->cycle_time + 0 }}s)</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Tanggal Produksi" for="p-tgl" name="production_date">
                    <input id="p-tgl" name="production_date" type="date" required value="{{ $formGagal ? old('production_date') : today()->toDateString() }}" class="kolom angka" @error('production_date') aria-invalid="true" @enderror>
                </x-bidang>
                <x-bidang label="Shift Kerja" for="p-shift" name="shift_id">
                    <select id="p-shift" name="shift_id" required class="kolom" @error('shift_id') aria-invalid="true" @enderror>
                        @foreach ($daftarShift as $s)
                            <option value="{{ $s->id }}" @selected((int) ($formGagal ? old('shift_id') : $shiftDefault) === $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Good Quantity (Bagus)" for="p-good" name="good_quantity">
                    <input id="p-good" name="good_quantity" type="number" inputmode="numeric" min="0" step="1" required placeholder="0"
                        value="{{ $formGagal ? old('good_quantity') : '' }}" class="kolom angka" @error('good_quantity') aria-invalid="true" @enderror data-jumlah>
                </x-bidang>
                <x-bidang label="Reject Quantity (Cacat)" for="p-reject" name="reject_quantity">
                    <input id="p-reject" name="reject_quantity" type="number" inputmode="numeric" min="0" step="1" required placeholder="0"
                        value="{{ $formGagal ? old('reject_quantity') : '0' }}" class="kolom angka" @error('reject_quantity') aria-invalid="true" @enderror data-jumlah>
                </x-bidang>
                <div class="col-span-2 flex items-center justify-between rounded-xl bg-abu px-3.5 py-2 text-kecil text-tinta-2">
                    <span>Total Kalkulasi:</span>
                    <span class="angka font-bold text-tinta"><span data-total>0</span> pcs</span>
                </div>
                @error('total_quantity')
                    <p class="col-span-2 text-kecil text-andon-merah">{{ $message }}</p>
                @enderror
                <x-bidang label="Catatan (Opsional)" for="p-notes" name="notes" class="col-span-2">
                    <input id="p-notes" name="notes" type="text" maxlength="500" value="{{ $formGagal ? old('notes') : '' }}" placeholder="Contoh: Burr tajam pada batch awal" class="kolom">
                </x-bidang>
                <button type="submit" class="tombol-utama col-span-2 mt-1" data-label-sibuk="Menyimpan…">
                    <x-ikon name="plus" class="size-4" />
                    Simpan Catatan Produksi
                </button>
            </form>
        </x-modal>
    @endif
</x-layouts.app>
