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
    <x-kepala-halaman judul="Mesin" deskripsi="Pilih mesin untuk memantau detail operasional, mengubah status, atau mencatat downtime.">
        @if ($bisaKelola)
            <x-slot:aksi>
                <a href="{{ route('master.index', ['tab' => 'mesin']) }}" class="tombol-garis">
                    <x-ikon name="cog" class="size-4" />
                    Kelola Master Mesin
                </a>
            </x-slot:aksi>
        @endif
    </x-kepala-halaman>

    <div id="segar-mesin-daftar" data-segar>
        <x-status-mesin :index="0" :daftar-mesin="$daftarMesin" :oee-per-mesin="$oeePerMesin" :terpilih="$terpilih"
            :tautan="fn ($m) => route('mesin.index', ['mesin' => $m->id, 'lingkup' => $lingkup])" />
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <x-kartu :index="1" judul="Detail mesin">
                @if (! $terpilih)
                    <x-kosong pesan="Pilih mesin di atas." tinggi="h-64" />
                @else
                    <div id="segar-mesin-detail" data-segar>
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-h3 font-extrabold font-stretch-semi-expanded">{{ $terpilih->name }}</p>
                                <div class="mt-2 flex items-center gap-2">
                                    <x-badge-status :status="$terpilih->status" />
                                    <span class="font-mono text-[12px] text-tinta-2">({{ $terpilih->status->value }})</span>
                                </div>
                            </div>
                            @if ($bisaKelola)
                                <div class="flex flex-wrap gap-2">
                                    <x-tombol-status-mesin :mesin="$terpilih" />
                                </div>
                            @endif
                        </div>

                        <dl class="angka mt-5 grid grid-cols-2 gap-3 border-y border-garis py-4 text-kecil">
                            <div>
                                <dt class="text-tinta-2">Kode</dt>
                                <dd class="m-0 font-semibold">{{ $terpilih->code }}</dd>
                            </div>
                            <div>
                                <dt class="text-tinta-2">Kapasitas Desain</dt>
                                <dd class="m-0 font-semibold">{{ $terpilih->capacity_per_hour ? Format::angka($terpilih->capacity_per_hour).' pcs/jam' : '—' }}</dd>
                            </div>
                        </dl>
                    </div>

                    @if ($terpilih->status === MachineStatus::Downtime)
                        <div class="mt-5 rounded-2xl bg-andon-merah/[0.06] p-4 text-kecil">
                            <div class="flex items-start gap-3">
                                <x-ikon name="octagon-alert" class="mt-0.5 size-4 text-andon-merah" />
                                <div>
                                    <p class="font-semibold text-andon-merah">Mesin sedang mengalami DOWNTIME terbuka.</p>
                                    <p class="mt-1 text-tinta-2">
                                        Setelah perbaikan selesai di lantai produksi, klik tombol <span class="font-semibold text-tinta">"Selesaikan downtime"</span> di tabel riwayat di bawah. Sistem akan mencatat waktu selesai, menghitung durasi, dan mengembalikan status mesin ke RUNNING.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @elseif ($bisaCatat && $daftarAlasan->isNotEmpty())
                        <form method="POST" action="{{ route('downtime.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2" data-kirim-sekali>
                            @csrf
                            <input type="hidden" name="_form" value="downtime">
                            <input type="hidden" name="mesin_id" value="{{ $terpilih->id }}">
                            <p class="font-semibold sm:col-span-2">Catat Mesin Berhenti (Lapor Downtime)</p>

                            <x-bidang label="Penyebab Downtime (Kategori Master)" for="d-reason" name="reason_id" class="sm:col-span-2">
                                <select id="d-reason" name="reason_id" required class="kolom" @error('reason_id') aria-invalid="true" @enderror>
                                    @foreach ($daftarAlasan as $r)
                                        <option value="{{ $r->id }}" @selected((int) old('reason_id') === $r->id)>[{{ $r->code }}] {{ $r->category }} — {{ $r->description }}</option>
                                    @endforeach
                                </select>
                            </x-bidang>

                            <x-bidang label="Waktu Mulai Berhenti" for="d-mulai" name="mulai">
                                <input id="d-mulai" name="mulai" type="time" value="{{ $formDowntimeGagal ? old('mulai') : now()->format('H:i') }}" class="kolom angka" @error('mulai') aria-invalid="true" @enderror data-isi-jam-sekarang>
                            </x-bidang>

                            <x-bidang label="Shift Kerja" for="d-shift" name="shift_id">
                                <select id="d-shift" name="shift_id" class="kolom">
                                    @foreach ($daftarShift as $s)
                                        <option value="{{ $s->id }}" @selected((int) ($formDowntimeGagal ? old('shift_id') : $shiftDefault) === $s->id)>{{ $s->name }} ({{ $s->start_time }}-{{ $s->end_time }})</option>
                                    @endforeach
                                </select>
                            </x-bidang>

                            <x-bidang label="Catatan / Gejala Kerusakan" for="d-alasan" name="action_taken" class="sm:col-span-2">
                                <input id="d-alasan" name="action_taken" type="text" maxlength="1000" value="{{ $formDowntimeGagal ? old('action_taken') : '' }}"
                                    placeholder="Contoh: Sensor tekanan hidrolik error, valve macet" class="kolom">
                            </x-bidang>

                            <div class="sm:col-span-2">
                                <button type="submit" class="tombol-utama" data-label-sibuk="Menyimpan…">Catat Downtime</button>
                            </div>
                        </form>
                    @elseif ($bisaCatat)
                        <p class="mt-5 text-kecil text-tinta-2">Belum ada alasan downtime di master data. Tambahkan dulu di Master Data &rsaquo; Alasan Downtime.</p>
                    @endif
                @endif
            </x-kartu>
        </div>
        <div class="lg:col-span-5" id="segar-mesin-oee" data-segar>
            <x-kartu-oee :index="2" judul="OEE {{ $terpilih?->name ?? 'mesin' }}" keterangan="Kinerja operasional mesin hari ini."
                :oee="$oeeTerpilih ? [
                    'availability' => $oeeTerpilih['metrics']['availability'] / 100,
                    'performance' => $oeeTerpilih['metrics']['performance'] / 100,
                    'quality' => $oeeTerpilih['metrics']['quality'] / 100,
                    'oee' => $oeeTerpilih['metrics']['oee'] / 100,
                ] : null" />
        </div>
        <div class="lg:col-span-12" id="segar-mesin-downtime" data-segar>
            <x-tabel-downtime :index="3" :downtimes="$downtimes" judul="Riwayat downtime" :bisa-tutup="$bisaCatat"
                :keterangan="$lingkup === 'mesin' && $terpilih ? $terpilih->name : 'Semua mesin'">
                <x-slot:aksi>
                    <div role="radiogroup" aria-label="Tampilkan downtime" class="flex rounded-full bg-abu p-1 text-kecil font-semibold">
                        @foreach (['mesin' => 'Mesin ini', 'semua' => 'Semua mesin'] as $nilai => $label)
                            <a href="{{ route('mesin.index', ['mesin' => $terpilih?->id, 'lingkup' => $nilai]) }}" role="radio" aria-checked="{{ $lingkup === $nilai ? 'true' : 'false' }}"
                                @class(['rounded-full px-3.5 py-1', 'bg-putih text-tinta shadow-sm' => $lingkup === $nilai, 'text-tinta-2 hover:text-tinta' => $lingkup !== $nilai])>{{ $label }}</a>
                        @endforeach
                    </div>
                </x-slot:aksi>
            </x-tabel-downtime>
        </div>
    </div>
</x-layouts.app>
