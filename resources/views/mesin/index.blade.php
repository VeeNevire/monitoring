@use('App\Enums\MachineStatus')
@use('App\Enums\Role')
@use('App\Support\Format')
@php
    $pengguna = auth()->user();
    $bisaKelola = $pengguna->hasRole(Role::Admin, Role::Supervisor);
    $bisaCatat = $pengguna->hasRole(Role::Operator, Role::Supervisor, Role::Admin);
    $oeeTerpilih = $terpilih ? $oeePerMesin->get($terpilih->id) : null;
    $formDowntimeGagal = old('_form') === 'downtime';
@endphp
<x-layouts.app judul="Mesin" menu="mesin" :segar="10">
    <x-kepala-halaman judul="Mesin" deskripsi="Pilih mesin untuk melihat detail, mengubah status, atau mencatat downtime.">
        @if ($bisaKelola)
            <x-slot:aksi>
                <a href="{{ route('master.index', ['tab' => 'mesin']) }}" class="btn btn-outline-secondary btn-sm">Kelola Master Mesin</a>
            </x-slot:aksi>
        @endif
    </x-kepala-halaman>

    <div class="row g-3">
        <div class="col-lg-4">
            <div id="segar-mesin-daftar" data-segar>
                <x-status-mesin :daftar-mesin="$daftarMesin" :oee-per-mesin="$oeePerMesin" :terpilih="$terpilih"
                    :tautan="fn ($m) => route('mesin.index', ['mesin' => $m->id, 'lingkup' => $lingkup])" />
            </div>
        </div>

        <div class="col-lg-8">
            <x-kartu judul="Detail mesin">
                @if (! $terpilih)
                    <x-kosong pesan="Pilih mesin dari daftar." />
                @else
                    <div id="segar-mesin-detail" data-segar>
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <h3 class="h5 mb-1">{{ $terpilih->name }}</h3>
                                <x-badge-status :status="$terpilih->status" />
                            </div>
                            @if ($bisaKelola)
                                <x-tombol-status-mesin :mesin="$terpilih" />
                            @endif
                        </div>

                        <table class="table table-sm table-bordered mb-3">
                            <tr>
                                <th class="w-25 table-light">Kode</th>
                                <td>{{ $terpilih->code }}</td>
                            </tr>
                            <tr>
                                <th class="table-light">Kapasitas Desain</th>
                                <td>{{ $terpilih->capacity_per_hour ? Format::angka($terpilih->capacity_per_hour).' pcs/jam' : '-' }}</td>
                            </tr>
                        </table>
                    </div>

                    @if ($terpilih->status === MachineStatus::Downtime)
                        <div class="alert alert-danger mb-0">
                            <strong>Mesin sedang downtime.</strong>
                            Setelah perbaikan selesai, klik tombol <strong>Selesaikan</strong> di tabel riwayat downtime di bawah.
                            Mesin akan kembali berstatus RUNNING.
                        </div>
                    @elseif ($bisaCatat && $daftarAlasan->isNotEmpty())
                        <h4 class="h6 mt-2">Catat mesin berhenti</h4>
                        <form method="POST" action="{{ route('downtime.store') }}" data-kirim-sekali>
                            @csrf
                            <input type="hidden" name="_form" value="downtime">
                            <input type="hidden" name="mesin_id" value="{{ $terpilih->id }}">
                            <div class="row">
                                <x-bidang label="Penyebab downtime" for="d-reason" name="reason_id" class="col-md-8">
                                    <select id="d-reason" name="reason_id" required @class(['form-select', 'is-invalid' => $errors->has('reason_id')])>
                                        @foreach ($daftarAlasan as $r)
                                            <option value="{{ $r->id }}" @selected((int) old('reason_id') === $r->id)>[{{ $r->code }}] {{ $r->category }} - {{ $r->description }}</option>
                                        @endforeach
                                    </select>
                                </x-bidang>
                                <x-bidang label="Jam mulai berhenti" for="d-mulai" name="mulai" class="col-md-4">
                                    <input id="d-mulai" name="mulai" type="time" value="{{ $formDowntimeGagal ? old('mulai') : now()->format('H:i') }}" @class(['form-control', 'is-invalid' => $errors->has('mulai')]) data-isi-jam-sekarang>
                                </x-bidang>
                                <x-bidang label="Catatan / gejala kerusakan" for="d-alasan" name="action_taken" class="col-12">
                                    <input id="d-alasan" name="action_taken" type="text" maxlength="1000" value="{{ $formDowntimeGagal ? old('action_taken') : '' }}"
                                        placeholder="Contoh: sensor tekanan error" class="form-control">
                                </x-bidang>
                            </div>
                            <button type="submit" class="btn btn-danger" data-label-sibuk="Menyimpan...">Catat Downtime</button>
                        </form>
                    @elseif ($bisaCatat)
                        <div class="alert alert-warning mb-0">Belum ada alasan downtime. Tambahkan dulu di Master Data, Alasan Downtime.</div>
                    @endif
                @endif
            </x-kartu>

            <div id="segar-mesin-oee" data-segar>
                <x-kartu-oee judul="OEE {{ $terpilih?->name ?? 'mesin' }}" keterangan="Kinerja mesin hari ini."
                    :oee="$oeeTerpilih ? [
                        'availability' => $oeeTerpilih['metrics']['availability'] / 100,
                        'performance' => $oeeTerpilih['metrics']['performance'] / 100,
                        'quality' => $oeeTerpilih['metrics']['quality'] / 100,
                        'oee' => $oeeTerpilih['metrics']['oee'] / 100,
                    ] : null" />
            </div>
        </div>
    </div>

    <div id="segar-mesin-downtime" data-segar>
        <x-tabel-downtime :downtimes="$downtimes" judul="Riwayat downtime" :bisa-tutup="$bisaCatat"
            :keterangan="$lingkup === 'mesin' && $terpilih ? $terpilih->name : 'Semua mesin'">
            <x-slot:aksi>
                <div class="btn-group btn-group-sm" role="group" aria-label="Tampilkan downtime">
                    @foreach (['mesin' => 'Mesin ini', 'semua' => 'Semua mesin'] as $nilai => $label)
                        <a href="{{ route('mesin.index', ['mesin' => $terpilih?->id, 'lingkup' => $nilai]) }}" class="btn {{ $lingkup === $nilai ? 'btn-primary' : 'btn-outline-primary' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </x-slot:aksi>
        </x-tabel-downtime>
    </div>
</x-layouts.app>
