@use('App\Enums\MachineStatus')
@use('App\Enums\Role')
@use('App\Models\DowntimeReason')
@use('App\Support\Format')
@php
    $pengguna = auth()->user();
    $isAdmin = $pengguna->hasRole(Role::Admin);
    $tabs = [
        'mesin' => ['Mesin', 'cog'],
        'produk' => ['Produk', 'package'],
        'shift' => ['Shift Kerja', 'clock'],
        'downtime' => ['Alasan Downtime', 'alert-circle'],
    ];
    if ($isAdmin) {
        $tabs['users'] = ['Pengguna', 'users'];
    }
    $formLama = old('_form');
    $mesinEditLama = $formLama === 'mesin-edit' ? (int) old('_mesin') : null;
    $labelKategori = [
        'Breakdown' => 'Breakdown (Kerusakan Mesin)',
    ];
@endphp
<x-layouts.app judul="Master Data" menu="master" :segar="null">
    <x-kepala-halaman judul="Master Data" deskripsi="Kelola referensi master data mesin, produk, shift, alasan downtime, dan pengguna." />

    <nav class="mb-6 flex flex-wrap gap-2 border-b border-garis pb-3" aria-label="Jenis master data">
        @foreach ($tabs as $kunci => [$label, $ikon])
            <a href="{{ route('master.index', ['tab' => $kunci]) }}" @if ($tab === $kunci) aria-current="page" @endif
                @class(['flex items-center gap-2 rounded-xl px-4 py-2 text-kecil font-semibold transition-all', 'bg-tinta text-putih shadow-sm' => $tab === $kunci, 'bg-putih text-tinta-2 ring-1 ring-garis hover:text-tinta' => $tab !== $kunci])>
                <x-ikon :name="$ikon" class="size-4" />
                {{ $label }}
            </a>
        @endforeach
    </nav>

    @if ($tab === 'mesin')
        @if ($isAdmin)
            <div class="mb-4 flex justify-end">
                <button type="button" class="tombol-utama" data-buka-modal="modal-mesin" data-mode="tambah">
                    <x-ikon name="plus" class="size-4" />
                    Tambah Mesin
                </button>
            </div>
        @endif

        <x-kartu judul="Daftar Mesin Pabrik" :keterangan="$daftarMesin->count().' mesin terdaftar di database'">
            @if ($daftarMesin->isEmpty())
                <x-kosong pesan="Belum ada mesin terdaftar." />
            @else
                <div class="-mx-5 overflow-x-auto">
                    <table class="w-full min-w-[38rem] border-collapse text-left text-kecil">
                        <thead>
                            <tr class="border-b border-garis text-tinta-2">
                                <th class="py-2.5 pl-5 pr-3 font-medium">Kode</th>
                                <th class="px-3 py-2.5 font-medium">Nama Mesin</th>
                                <th class="px-3 py-2.5 text-right font-medium">Kapasitas</th>
                                <th class="px-3 py-2.5 text-center font-medium">Status</th>
                                <th class="py-2.5 pl-3 pr-5 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($daftarMesin as $m)
                                <tr>
                                    <td class="whitespace-nowrap py-3 pl-5 pr-3 font-mono font-bold text-sinyal">{{ $m->code }}</td>
                                    <td class="px-3 py-3 font-semibold text-tinta">{{ $m->name }}</td>
                                    <td class="angka px-3 py-3 text-right font-bold">{{ $m->capacity_per_hour ? Format::angka($m->capacity_per_hour).' pcs/j' : '—' }}</td>
                                    <td class="px-3 py-3 text-center"><x-badge-status :status="$m->status" /></td>
                                    <td class="py-3 pl-3 pr-5 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <x-tombol-status-mesin :mesin="$m" ringkas />
                                            <button type="button" title="Edit Mesin" aria-label="Edit mesin {{ $m->name }}" data-buka-modal="modal-mesin" data-mode="edit"
                                                data-aksi="{{ route('master.mesin.update', $m) }}" data-id="{{ $m->id }}"
                                                data-isi="{{ json_encode(['code' => $m->code, 'name' => $m->name, 'capacity_per_hour' => $m->capacity_per_hour ?? 100, 'status' => $m->status->value]) }}"
                                                class="cursor-pointer rounded-lg p-1.5 text-tinta-2 hover:bg-abu hover:text-tinta">
                                                <x-ikon name="pencil" class="size-3.5" />
                                            </button>
                                            @if ($isAdmin)
                                                <form method="POST" action="{{ route('master.mesin.destroy', $m) }}" data-konfirmasi="Hapus mesin {{ $m->name }} ({{ $m->code }})?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="Hapus Mesin" aria-label="Hapus mesin {{ $m->name }}" class="cursor-pointer rounded-lg p-1.5 text-tinta-2 hover:bg-andon-merah/10 hover:text-andon-merah">
                                                        <x-ikon name="trash-2" class="size-3.5" />
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kartu>

        @php
            $modeEdit = $formLama === 'mesin-edit';
            $bukaMesin = in_array($formLama, ['mesin-tambah', 'mesin-edit'], true);
        @endphp
        <x-modal id="modal-mesin" :judul="$modeEdit ? 'Edit Mesin' : 'Tambah Mesin Baru'" deskripsi="Isi kode, nama mesin, kapasitas desain, dan status operasional." :buka="$bukaMesin">
            <form method="POST" action="{{ $modeEdit && $mesinEditLama ? route('master.mesin.update', $mesinEditLama) : route('master.mesin.store') }}" class="space-y-3.5"
                data-form-mesin data-aksi-tambah="{{ route('master.mesin.store') }}" data-kirim-sekali>
                @csrf
                <input type="hidden" name="_method" value="PUT" data-metode @disabled(! $modeEdit)>
                <input type="hidden" name="_form" value="{{ $modeEdit ? 'mesin-edit' : 'mesin-tambah' }}" data-nama-form>
                <input type="hidden" name="_mesin" value="{{ $mesinEditLama }}" data-isi-id>
                <x-bidang label="Kode Mesin" for="m-code" name="code">
                    <input id="m-code" name="code" required minlength="2" maxlength="50" placeholder="Contoh: MCH-006 atau PRS-03" value="{{ $bukaMesin ? old('code') : '' }}" class="kolom" @error('code') aria-invalid="true" @enderror>
                </x-bidang>
                <x-bidang label="Nama Mesin" for="m-name" name="name">
                    <input id="m-name" name="name" required minlength="2" maxlength="100" placeholder="Contoh: Mesin Cat Stay 1" value="{{ $bukaMesin ? old('name') : '' }}" class="kolom" @error('name') aria-invalid="true" @enderror>
                </x-bidang>
                <x-bidang label="Kapasitas Desain (pcs / jam)" for="m-cap" name="capacity_per_hour">
                    <input id="m-cap" name="capacity_per_hour" type="number" min="1" step="1" required value="{{ $bukaMesin ? old('capacity_per_hour') : '100' }}" class="kolom angka" @error('capacity_per_hour') aria-invalid="true" @enderror>
                </x-bidang>
                <x-bidang label="Status Operasional Awal" for="m-stat" name="status">
                    <select id="m-stat" name="status" class="kolom">
                        @foreach ([MachineStatus::Idle, MachineStatus::Running, MachineStatus::Maintenance, MachineStatus::Downtime] as $status)
                            <option value="{{ $status->value }}" @selected(($bukaMesin ? old('status') : 'IDLE') === $status->value)>{{ $status->formLabel() }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <div class="flex gap-2 pt-2">
                    <button type="button" data-tutup-modal class="tombol-garis flex-1">Batal</button>
                    <button type="submit" class="tombol-utama flex-1" data-label-sibuk="Menyimpan…">
                        <x-ikon name="plus" class="size-4" />
                        <span data-label-kirim data-label-tambah="Tambah Mesin" data-label-edit="Simpan Perubahan">{{ $modeEdit ? 'Simpan Perubahan' : 'Tambah Mesin' }}</span>
                    </button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($tab === 'produk')
        @if ($isAdmin)
            <div class="mb-4 flex justify-end">
                <button type="button" class="tombol-utama" data-buka-modal="modal-produk"><x-ikon name="plus" class="size-4" /> Tambah Produk</button>
            </div>
        @endif
        <x-kartu judul="Daftar Produk" :keterangan="$daftarProduk->count().' produk terdaftar'">
            @if ($daftarProduk->isEmpty())
                <x-kosong pesan="Belum ada produk." />
            @else
                <div class="-mx-5 overflow-x-auto">
                    <table class="w-full min-w-[34rem] border-collapse text-left text-kecil">
                        <thead>
                            <tr class="border-b border-garis text-tinta-2">
                                <th class="py-2.5 pl-5 pr-3 font-medium">SKU</th>
                                <th class="px-3 py-2.5 font-medium">Nama Produk</th>
                                <th class="px-3 py-2.5 text-right font-medium">Cycle Time (s)</th>
                                <th class="py-2.5 pl-3 pr-5 font-medium">Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($daftarProduk as $p)
                                <tr>
                                    <td class="whitespace-nowrap py-3 pl-5 pr-3 font-mono font-bold text-sinyal">{{ $p->sku }}</td>
                                    <td class="px-3 py-3 font-semibold text-tinta">{{ $p->name }}</td>
                                    <td class="angka px-3 py-3 text-right font-bold">{{ $p->cycle_time + 0 }} s</td>
                                    <td class="py-3 pl-3 pr-5 text-tinta-2">{{ $p->description ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kartu>
        @if ($isAdmin)
            @php $buka = $formLama === 'produk'; @endphp
            <x-modal id="modal-produk" judul="Tambah Produk" deskripsi="Tambahkan master produk beserta ideal cycle time." :buka="$buka">
                <form method="POST" action="{{ route('master.produk.store') }}" class="space-y-3.5" data-kirim-sekali>
                    @csrf
                    <input type="hidden" name="_form" value="produk">
                    <x-bidang label="SKU / Kode Produk" for="prd-sku" name="sku">
                        <input id="prd-sku" name="sku" required maxlength="100" placeholder="Contoh: PRD-CHASSIS-02" value="{{ $buka ? old('sku') : '' }}" class="kolom" @error('sku') aria-invalid="true" @enderror>
                    </x-bidang>
                    <x-bidang label="Nama Produk" for="prd-name" name="name">
                        <input id="prd-name" name="name" required maxlength="255" placeholder="Contoh: Rear Axle Support" value="{{ $buka ? old('name') : '' }}" class="kolom" @error('name') aria-invalid="true" @enderror>
                    </x-bidang>
                    <x-bidang label="Ideal Cycle Time (detik/unit)" for="prd-ct" name="cycle_time">
                        <input id="prd-ct" name="cycle_time" required type="number" step="0.1" min="0.1" placeholder="Contoh: 4.5" value="{{ $buka ? old('cycle_time') : '' }}" class="kolom" @error('cycle_time') aria-invalid="true" @enderror>
                    </x-bidang>
                    <x-bidang label="Deskripsi" for="prd-desc" name="description">
                        <input id="prd-desc" name="description" maxlength="255" placeholder="Keterangan komponen" value="{{ $buka ? old('description') : '' }}" class="kolom">
                    </x-bidang>
                    <div class="flex gap-2 pt-2">
                        <button type="button" data-tutup-modal class="tombol-garis flex-1">Batal</button>
                        <button type="submit" class="tombol-utama flex-1" data-label-sibuk="Menyimpan…"><x-ikon name="plus" class="size-4" /> Tambah Produk</button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endif

    @if ($tab === 'shift')
        @if ($isAdmin)
            <div class="mb-4 flex justify-end">
                <button type="button" class="tombol-utama" data-buka-modal="modal-shift"><x-ikon name="plus" class="size-4" /> Tambah Shift</button>
            </div>
        @endif
        <x-kartu judul="Daftar Jadwal Shift" :keterangan="$daftarShift->count().' shift terkonfigurasi'">
            @if ($daftarShift->isEmpty())
                <x-kosong pesan="Belum ada shift." />
            @else
                <div class="-mx-5 overflow-x-auto">
                    <table class="w-full min-w-[34rem] border-collapse text-left text-kecil">
                        <thead>
                            <tr class="border-b border-garis text-tinta-2">
                                <th class="py-2.5 pl-5 pr-3 font-medium">Shift</th>
                                <th class="px-3 py-2.5 font-medium">Jam Kerja</th>
                                <th class="py-2.5 pl-3 pr-5 text-right font-medium">Durasi Terencana</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($daftarShift as $s)
                                <tr>
                                    <td class="py-3 pl-5 pr-3 font-semibold text-tinta">{{ $s->name }}</td>
                                    <td class="px-3 py-3 font-mono">{{ $s->start_time }} — {{ $s->end_time }}</td>
                                    <td class="py-3 pl-3 pr-5 text-right font-bold">{{ $s->planned_duration_minutes }} menit</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kartu>
        @if ($isAdmin)
            @php $buka = $formLama === 'shift'; @endphp
            <x-modal id="modal-shift" judul="Tambah Shift Kerja" deskripsi="Atur jam mulai, jam selesai, dan durasi rencana shift." :buka="$buka">
                <form method="POST" action="{{ route('master.shift.store') }}" class="space-y-3.5" data-kirim-sekali>
                    @csrf
                    <input type="hidden" name="_form" value="shift">
                    <x-bidang label="Nama Shift" for="sh-name" name="name">
                        <input id="sh-name" name="name" required maxlength="100" placeholder="Contoh: Shift 4 (Lembur)" value="{{ $buka ? old('name') : '' }}" class="kolom" @error('name') aria-invalid="true" @enderror>
                    </x-bidang>
                    <div class="grid grid-cols-2 gap-2">
                        <x-bidang label="Jam Mulai" for="sh-start" name="start_time">
                            <input id="sh-start" name="start_time" required type="time" value="{{ $buka ? old('start_time') : '07:00' }}" class="kolom" @error('start_time') aria-invalid="true" @enderror>
                        </x-bidang>
                        <x-bidang label="Jam Selesai" for="sh-end" name="end_time">
                            <input id="sh-end" name="end_time" required type="time" value="{{ $buka ? old('end_time') : '15:00' }}" class="kolom" @error('end_time') aria-invalid="true" @enderror>
                        </x-bidang>
                    </div>
                    <x-bidang label="Durasi Rencana (Menit)" for="sh-dur" name="planned_duration_minutes">
                        <input id="sh-dur" name="planned_duration_minutes" required type="number" min="1" max="1440" value="{{ $buka ? old('planned_duration_minutes') : '480' }}" class="kolom" @error('planned_duration_minutes') aria-invalid="true" @enderror>
                    </x-bidang>
                    <div class="flex gap-2 pt-2">
                        <button type="button" data-tutup-modal class="tombol-garis flex-1">Batal</button>
                        <button type="submit" class="tombol-utama flex-1" data-label-sibuk="Menyimpan…"><x-ikon name="plus" class="size-4" /> Tambah Shift</button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endif

    @if ($tab === 'downtime')
        @if ($isAdmin)
            <div class="mb-4 flex justify-end">
                <button type="button" class="tombol-utama" data-buka-modal="modal-alasan"><x-ikon name="plus" class="size-4" /> Tambah Alasan Downtime</button>
            </div>
        @endif
        <x-kartu judul="Daftar Alasan Downtime" :keterangan="$daftarAlasan->count().' alasan terdaftar'">
            @if ($daftarAlasan->isEmpty())
                <x-kosong pesan="Belum ada data." />
            @else
                <div class="-mx-5 overflow-x-auto">
                    <table class="w-full min-w-[34rem] border-collapse text-left text-kecil">
                        <thead>
                            <tr class="border-b border-garis text-tinta-2">
                                <th class="py-2.5 pl-5 pr-3 font-medium">Kode</th>
                                <th class="px-3 py-2.5 font-medium">Kategori</th>
                                <th class="py-2.5 pl-3 pr-5 font-medium">Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($daftarAlasan as $r)
                                <tr>
                                    <td class="whitespace-nowrap py-3 pl-5 pr-3 font-mono font-bold text-sinyal">{{ $r->code }}</td>
                                    <td class="px-3 py-3 font-semibold text-tinta">{{ $r->category }}</td>
                                    <td class="py-3 pl-3 pr-5 text-tinta-2">{{ $r->description }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kartu>
        @if ($isAdmin)
            @php $buka = $formLama === 'alasan'; @endphp
            <x-modal id="modal-alasan" judul="Tambah Alasan Downtime" deskripsi="Tambahkan kategori dan kode alasan downtime mesin." :buka="$buka">
                <form method="POST" action="{{ route('master.alasan.store') }}" class="space-y-3.5" data-kirim-sekali>
                    @csrf
                    <input type="hidden" name="_form" value="alasan">
                    <x-bidang label="Kode Alasan" for="dt-code" name="code">
                        <input id="dt-code" name="code" required maxlength="50" placeholder="Contoh: BRK-002" value="{{ $buka ? old('code') : '' }}" class="kolom" @error('code') aria-invalid="true" @enderror>
                    </x-bidang>
                    <x-bidang label="Kategori" for="dt-cat" name="category">
                        <select id="dt-cat" name="category" class="kolom">
                            @foreach (DowntimeReason::CATEGORIES as $kategori)
                                <option value="{{ $kategori }}" @selected(($buka ? old('category') : 'Breakdown') === $kategori)>{{ $labelKategori[$kategori] ?? $kategori }}</option>
                            @endforeach
                        </select>
                    </x-bidang>
                    <x-bidang label="Deskripsi Detail" for="dt-desc" name="description">
                        <input id="dt-desc" name="description" required maxlength="255" placeholder="Contoh: Motor servo overload" value="{{ $buka ? old('description') : '' }}" class="kolom" @error('description') aria-invalid="true" @enderror>
                    </x-bidang>
                    <div class="flex gap-2 pt-2">
                        <button type="button" data-tutup-modal class="tombol-garis flex-1">Batal</button>
                        <button type="submit" class="tombol-utama flex-1" data-label-sibuk="Menyimpan…"><x-ikon name="plus" class="size-4" /> Tambah Alasan</button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endif

    @if ($tab === 'users' && $isAdmin)
        <div class="mb-4 flex justify-end">
            <button type="button" class="tombol-utama" data-buka-modal="modal-pengguna"><x-ikon name="plus" class="size-4" /> Tambah Pengguna</button>
        </div>
        <x-kartu judul="Daftar Pengguna Sistem" :keterangan="$daftarPengguna->where('is_active', true)->count().' akun aktif dari '.$daftarPengguna->count().' akun'">
            @if ($daftarPengguna->isEmpty())
                <x-kosong pesan="Belum ada pengguna." />
            @else
                <div class="-mx-5 overflow-x-auto">
                    <table class="w-full min-w-[34rem] border-collapse text-left text-kecil">
                        <thead>
                            <tr class="border-b border-garis text-tinta-2">
                                <th class="py-2.5 pl-5 pr-3 font-medium">Username</th>
                                <th class="px-3 py-2.5 font-medium">Nama Lengkap</th>
                                <th class="px-3 py-2.5 font-medium">Email</th>
                                <th class="py-2.5 pl-3 pr-5 text-center font-medium">Role</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-garis">
                            @foreach ($daftarPengguna as $u)
                                <tr @class(['opacity-60' => ! $u->is_active])>
                                    <td class="whitespace-nowrap py-3 pl-5 pr-3 font-bold text-tinta">
                                        {{ '@'.$u->username }}
                                        @unless ($u->is_active)
                                            <span class="ml-1 rounded-full bg-abu px-2 py-0.5 text-[10.5px] font-semibold text-tinta-2">nonaktif</span>
                                        @endunless
                                    </td>
                                    <td class="px-3 py-3 font-medium text-tinta">{{ $u->full_name }}</td>
                                    <td class="px-3 py-3 text-tinta-2">{{ $u->email }}</td>
                                    <td class="py-3 pl-3 pr-5 text-center">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-sinyal/10 px-2.5 py-0.5 text-[11px] font-bold text-sinyal">
                                            <x-ikon name="shield" class="size-3" />
                                            {{ $u->role->value }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kartu>
        @php $buka = $formLama === 'pengguna'; @endphp
        <x-modal id="modal-pengguna" judul="Tambah Pengguna Baru" deskripsi="Daftarkan akun pengguna beserta role hak aksesnya." :buka="$buka">
            <form method="POST" action="{{ route('master.pengguna.store') }}" class="space-y-3.5" data-kirim-sekali>
                @csrf
                <input type="hidden" name="_form" value="pengguna">
                <x-bidang label="Nama Pengguna (Username)" for="usr-name" name="username">
                    <input id="usr-name" name="username" required minlength="3" maxlength="50" placeholder="Contoh: op_rini" value="{{ $buka ? old('username') : '' }}" class="kolom" @error('username') aria-invalid="true" @enderror>
                </x-bidang>
                <x-bidang label="Email" for="usr-email" name="email">
                    <input id="usr-email" name="email" required type="email" placeholder="Contoh: rini@pms.local" value="{{ $buka ? old('email') : '' }}" class="kolom" @error('email') aria-invalid="true" @enderror>
                </x-bidang>
                <x-bidang label="Nama Lengkap" for="usr-full" name="full_name">
                    <input id="usr-full" name="full_name" required minlength="2" placeholder="Contoh: Rini Handayani" value="{{ $buka ? old('full_name') : '' }}" class="kolom" @error('full_name') aria-invalid="true" @enderror>
                </x-bidang>
                <x-bidang label="Role / Hak Akses" for="usr-role" name="role">
                    <select id="usr-role" name="role" class="kolom">
                        @foreach ([Role::Operator, Role::Supervisor, Role::Manager, Role::Admin] as $role)
                            <option value="{{ $role->value }}" @selected(($buka ? old('role') : 'OPERATOR') === $role->value)>{{ $role->value }} ({{ $role->description() }})</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Kata Sandi Awal" for="usr-pass" name="password">
                    <input id="usr-pass" name="password" required minlength="6" type="password" placeholder="Minimal 6 karakter" autocomplete="new-password" class="kolom" @error('password') aria-invalid="true" @enderror>
                </x-bidang>
                <div class="flex gap-2 pt-2">
                    <button type="button" data-tutup-modal class="tombol-garis flex-1">Batal</button>
                    <button type="submit" class="tombol-utama flex-1" data-label-sibuk="Menyimpan…"><x-ikon name="plus" class="size-4" /> Daftarkan Pengguna</button>
                </div>
            </form>
        </x-modal>
    @endif
</x-layouts.app>
