@use('App\Enums\MachineStatus')
@use('App\Enums\Role')
@use('App\Models\DowntimeReason')
@use('App\Support\Format')
@php
    $pengguna = auth()->user();
    $isAdmin = $pengguna->hasRole(Role::Admin);
    $tabs = [
        'mesin' => 'Mesin',
        'produk' => 'Produk',
        'downtime' => 'Alasan Downtime',
    ];
    if ($isAdmin) {
        $tabs['users'] = 'Pengguna';
    }
    $formLama = old('_form');
    $mesinEditLama = $formLama === 'mesin-edit' ? (int) old('_mesin') : null;
    $labelKategori = [
        'Breakdown' => 'Breakdown (Kerusakan Mesin)',
    ];
    $kelas = fn (string $nama, bool $buka) => $buka && $errors->has($nama) ? 'form-control is-invalid' : 'form-control';
@endphp
<x-layouts.app judul="Master Data" menu="master" :segar="null">
    <x-kepala-halaman judul="Master Data" deskripsi="Kelola data mesin, produk, alasan downtime, dan pengguna." />

    <ul class="nav nav-tabs mb-3" aria-label="Jenis master data">
        @foreach ($tabs as $kunci => $label)
            <li class="nav-item">
                <a href="{{ route('master.index', ['tab' => $kunci]) }}" class="nav-link {{ $tab === $kunci ? 'active' : '' }}" @if ($tab === $kunci) aria-current="page" @endif>{{ $label }}</a>
            </li>
        @endforeach
    </ul>

    @if ($tab === 'mesin')
        <x-kartu judul="Daftar Mesin" :keterangan="$daftarMesin->count().' mesin terdaftar'">
            @if ($isAdmin)
                <x-slot:aksi>
                    <button type="button" class="btn btn-sm btn-primary" data-buka-modal="modal-mesin" data-mode="tambah">+ Tambah Mesin</button>
                </x-slot:aksi>
            @endif
            @if ($daftarMesin->isEmpty())
                <x-kosong pesan="Belum ada mesin terdaftar." />
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-striped table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Nama Mesin</th>
                                <th class="text-end">Kapasitas</th>
                                <th class="text-center">Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftarMesin as $m)
                                <tr>
                                    <td class="fw-bold">{{ $m->code }}</td>
                                    <td>{{ $m->name }}</td>
                                    <td class="text-end">{{ $m->capacity_per_hour ? Format::angka($m->capacity_per_hour).' pcs/jam' : '-' }}</td>
                                    <td class="text-center"><x-badge-status :status="$m->status" /></td>
                                    <td class="text-end text-nowrap">
                                        <x-tombol-status-mesin :mesin="$m" ringkas />
                                        <button type="button" class="btn btn-sm btn-outline-primary" aria-label="Edit mesin {{ $m->name }}" data-buka-modal="modal-mesin" data-mode="edit"
                                            data-aksi="{{ route('master.mesin.update', $m) }}" data-id="{{ $m->id }}"
                                            data-isi="{{ json_encode(['code' => $m->code, 'name' => $m->name, 'capacity_per_hour' => $m->capacity_per_hour ?? 100, 'status' => $m->status->value]) }}">Edit</button>
                                        @if ($isAdmin)
                                            <form method="POST" action="{{ route('master.mesin.destroy', $m) }}" class="d-inline" data-konfirmasi="Hapus mesin {{ $m->name }} ({{ $m->code }})?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Hapus mesin {{ $m->name }}">Hapus</button>
                                            </form>
                                        @endif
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
        <x-modal id="modal-mesin" :judul="$modeEdit ? 'Edit Mesin' : 'Tambah Mesin Baru'" deskripsi="Isi kode, nama mesin, kapasitas desain, dan status." :buka="$bukaMesin">
            <form method="POST" action="{{ $modeEdit && $mesinEditLama ? route('master.mesin.update', $mesinEditLama) : route('master.mesin.store') }}"
                data-form-mesin data-aksi-tambah="{{ route('master.mesin.store') }}" data-kirim-sekali>
                @csrf
                <input type="hidden" name="_method" value="PUT" data-metode @disabled(! $modeEdit)>
                <input type="hidden" name="_form" value="{{ $modeEdit ? 'mesin-edit' : 'mesin-tambah' }}" data-nama-form>
                <input type="hidden" name="_mesin" value="{{ $mesinEditLama }}" data-isi-id>
                <x-bidang label="Kode mesin" for="m-code" name="code">
                    <input id="m-code" name="code" required minlength="2" maxlength="50" placeholder="Contoh: MCH-006" value="{{ $bukaMesin ? old('code') : '' }}" class="{{ $kelas('code', $bukaMesin) }}">
                </x-bidang>
                <x-bidang label="Nama mesin" for="m-name" name="name">
                    <input id="m-name" name="name" required minlength="2" maxlength="100" placeholder="Contoh: Mesin Cat Stay 1" value="{{ $bukaMesin ? old('name') : '' }}" class="{{ $kelas('name', $bukaMesin) }}">
                </x-bidang>
                <x-bidang label="Kapasitas desain (pcs/jam)" for="m-cap" name="capacity_per_hour">
                    <input id="m-cap" name="capacity_per_hour" type="number" min="1" step="1" required value="{{ $bukaMesin ? old('capacity_per_hour') : '100' }}" class="{{ $kelas('capacity_per_hour', $bukaMesin) }}">
                </x-bidang>
                <x-bidang label="Status awal" for="m-stat" name="status">
                    <select id="m-stat" name="status" class="form-select">
                        @foreach ([MachineStatus::Idle, MachineStatus::Running, MachineStatus::Maintenance, MachineStatus::Downtime] as $status)
                            <option value="{{ $status->value }}" @selected(($bukaMesin ? old('status') : 'IDLE') === $status->value)>{{ $status->formLabel() }}</option>
                        @endforeach
                    </select>
                </x-bidang>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" data-label-sibuk="Menyimpan...">
                        <span data-label-kirim data-label-tambah="Tambah Mesin" data-label-edit="Simpan Perubahan">{{ $modeEdit ? 'Simpan Perubahan' : 'Tambah Mesin' }}</span>
                    </button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($tab === 'produk')
        <x-kartu judul="Daftar Produk" :keterangan="$daftarProduk->count().' produk terdaftar'">
            @if ($isAdmin)
                <x-slot:aksi>
                    <button type="button" class="btn btn-sm btn-primary" data-buka-modal="modal-produk">+ Tambah Produk</button>
                </x-slot:aksi>
            @endif
            @if ($daftarProduk->isEmpty())
                <x-kosong pesan="Belum ada produk." />
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>SKU</th>
                                <th>Nama Produk</th>
                                <th class="text-end">Cycle Time</th>
                                <th>Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftarProduk as $p)
                                <tr>
                                    <td class="fw-bold">{{ $p->sku }}</td>
                                    <td>{{ $p->name }}</td>
                                    <td class="text-end">{{ $p->cycle_time + 0 }} detik</td>
                                    <td class="text-muted">{{ $p->description ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kartu>
        @if ($isAdmin)
            @php $buka = $formLama === 'produk'; @endphp
            <x-modal id="modal-produk" judul="Tambah Produk" deskripsi="Tambahkan produk beserta ideal cycle time." :buka="$buka">
                <form method="POST" action="{{ route('master.produk.store') }}" data-kirim-sekali>
                    @csrf
                    <input type="hidden" name="_form" value="produk">
                    <x-bidang label="SKU / kode produk" for="prd-sku" name="sku">
                        <input id="prd-sku" name="sku" required maxlength="100" placeholder="Contoh: STY-SPN-02" value="{{ $buka ? old('sku') : '' }}" class="{{ $kelas('sku', $buka) }}">
                    </x-bidang>
                    <x-bidang label="Nama produk" for="prd-name" name="name">
                        <input id="prd-name" name="name" required maxlength="255" value="{{ $buka ? old('name') : '' }}" class="{{ $kelas('name', $buka) }}">
                    </x-bidang>
                    <x-bidang label="Ideal cycle time (detik/unit)" for="prd-ct" name="cycle_time">
                        <input id="prd-ct" name="cycle_time" required type="number" step="0.1" min="0.1" placeholder="Contoh: 4.5" value="{{ $buka ? old('cycle_time') : '' }}" class="{{ $kelas('cycle_time', $buka) }}">
                    </x-bidang>
                    <x-bidang label="Deskripsi" for="prd-desc" name="description">
                        <input id="prd-desc" name="description" maxlength="255" value="{{ $buka ? old('description') : '' }}" class="form-control">
                    </x-bidang>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" data-label-sibuk="Menyimpan...">Tambah Produk</button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endif

    @if ($tab === 'downtime')
        <x-kartu judul="Daftar Alasan Downtime" :keterangan="$daftarAlasan->count().' alasan terdaftar'">
            @if ($isAdmin)
                <x-slot:aksi>
                    <button type="button" class="btn btn-sm btn-primary" data-buka-modal="modal-alasan">+ Tambah Alasan</button>
                </x-slot:aksi>
            @endif
            @if ($daftarAlasan->isEmpty())
                <x-kosong pesan="Belum ada data." />
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Kategori</th>
                                <th>Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftarAlasan as $r)
                                <tr>
                                    <td class="fw-bold">{{ $r->code }}</td>
                                    <td>{{ $r->category }}</td>
                                    <td class="text-muted">{{ $r->description }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kartu>
        @if ($isAdmin)
            @php $buka = $formLama === 'alasan'; @endphp
            <x-modal id="modal-alasan" judul="Tambah Alasan Downtime" deskripsi="Tambahkan kode dan kategori alasan mesin berhenti." :buka="$buka">
                <form method="POST" action="{{ route('master.alasan.store') }}" data-kirim-sekali>
                    @csrf
                    <input type="hidden" name="_form" value="alasan">
                    <x-bidang label="Kode alasan" for="dt-code" name="code">
                        <input id="dt-code" name="code" required maxlength="50" placeholder="Contoh: BRK-002" value="{{ $buka ? old('code') : '' }}" class="{{ $kelas('code', $buka) }}">
                    </x-bidang>
                    <x-bidang label="Kategori" for="dt-cat" name="category">
                        <select id="dt-cat" name="category" class="form-select">
                            @foreach (DowntimeReason::CATEGORIES as $kategori)
                                <option value="{{ $kategori }}" @selected(($buka ? old('category') : 'Breakdown') === $kategori)>{{ $labelKategori[$kategori] ?? $kategori }}</option>
                            @endforeach
                        </select>
                    </x-bidang>
                    <x-bidang label="Deskripsi" for="dt-desc" name="description">
                        <input id="dt-desc" name="description" required maxlength="255" placeholder="Contoh: Motor servo overload" value="{{ $buka ? old('description') : '' }}" class="{{ $kelas('description', $buka) }}">
                    </x-bidang>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" data-label-sibuk="Menyimpan...">Tambah Alasan</button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endif

    @if ($tab === 'users' && $isAdmin)
        <x-kartu judul="Daftar Pengguna" :keterangan="$daftarPengguna->where('is_active', true)->count().' akun aktif dari '.$daftarPengguna->count().' akun'">
            <x-slot:aksi>
                <button type="button" class="btn btn-sm btn-primary" data-buka-modal="modal-pengguna">+ Tambah Pengguna</button>
            </x-slot:aksi>
            @if ($daftarPengguna->isEmpty())
                <x-kosong pesan="Belum ada pengguna." />
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th class="text-center">Role</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftarPengguna as $u)
                                <tr @class(['text-muted' => ! $u->is_active])>
                                    <td class="fw-bold">
                                        {{ '@'.$u->username }}
                                        @unless ($u->is_active)
                                            <span class="badge text-bg-secondary">nonaktif</span>
                                        @endunless
                                    </td>
                                    <td>{{ $u->full_name }}</td>
                                    <td>{{ $u->email }}</td>
                                    <td class="text-center"><span class="badge text-bg-info">{{ $u->role->value }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kartu>
        @php $buka = $formLama === 'pengguna'; @endphp
        <x-modal id="modal-pengguna" judul="Tambah Pengguna Baru" deskripsi="Daftarkan akun pengguna beserta hak aksesnya." :buka="$buka">
            <form method="POST" action="{{ route('master.pengguna.store') }}" data-kirim-sekali>
                @csrf
                <input type="hidden" name="_form" value="pengguna">
                <x-bidang label="Username" for="usr-name" name="username">
                    <input id="usr-name" name="username" required minlength="3" maxlength="50" placeholder="Contoh: op_rini" value="{{ $buka ? old('username') : '' }}" class="{{ $kelas('username', $buka) }}">
                </x-bidang>
                <x-bidang label="Email" for="usr-email" name="email">
                    <input id="usr-email" name="email" required type="email" placeholder="Contoh: rini@pms.local" value="{{ $buka ? old('email') : '' }}" class="{{ $kelas('email', $buka) }}">
                </x-bidang>
                <x-bidang label="Nama lengkap" for="usr-full" name="full_name">
                    <input id="usr-full" name="full_name" required minlength="2" value="{{ $buka ? old('full_name') : '' }}" class="{{ $kelas('full_name', $buka) }}">
                </x-bidang>
                <x-bidang label="Role" for="usr-role" name="role">
                    <select id="usr-role" name="role" class="form-select">
                        @foreach ([Role::Operator, Role::Supervisor, Role::Manager, Role::Admin] as $role)
                            <option value="{{ $role->value }}" @selected(($buka ? old('role') : 'OPERATOR') === $role->value)>{{ $role->value }} ({{ $role->description() }})</option>
                        @endforeach
                    </select>
                </x-bidang>
                <x-bidang label="Kata sandi awal" for="usr-pass" name="password">
                    <input id="usr-pass" name="password" required minlength="6" type="password" placeholder="Minimal 6 karakter" autocomplete="new-password" class="{{ $kelas('password', $buka) }}">
                </x-bidang>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" data-label-sibuk="Menyimpan...">Daftarkan Pengguna</button>
                </div>
            </form>
        </x-modal>
    @endif
</x-layouts.app>
