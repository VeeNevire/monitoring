@props(['downtimes', 'judul' => 'Downtime', 'keterangan' => null, 'bisaTutup' => false, 'index' => 0])
{{-- Tabel catatan downtime; downtime terbuka bisa diselesaikan lewat modal. --}}
@use('App\Enums\DowntimeStatus')
@use('App\Support\Format')
<x-kartu :judul="$judul" :keterangan="$keterangan" {{ $attributes }}>
    @isset($aksi)
        <x-slot:aksi>{{ $aksi }}</x-slot:aksi>
    @endisset

    @if ($downtimes->isEmpty())
        <x-kosong pesan="Belum ada downtime tercatat." />
    @else
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mesin</th>
                        <th>Mulai</th>
                        <th>Selesai</th>
                        <th>Durasi</th>
                        <th>Penyebab / Tindakan</th>
                        @if ($bisaTutup)
                            <th><span class="visually-hidden">Aksi</span></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($downtimes as $d)
                        @php $aktif = $d->status === DowntimeStatus::Open; @endphp
                        <tr @class(['table-danger' => $aktif])>
                            <td>
                                <div class="fw-semibold">{{ $d->mesin->name }}</div>
                                <small class="text-muted">{{ $d->mesin->code }}</small>
                            </td>
                            <td class="text-nowrap">{{ Format::tanggalPendek($d->start_time) }}, {{ Format::jamMenit($d->start_time) }}</td>
                            <td class="text-nowrap">
                                @if ($aktif)
                                    <span class="badge text-bg-danger">Masih berhenti</span>
                                @else
                                    {{ $d->end_time ? Format::jamMenit($d->end_time) : '-' }}
                                @endif
                            </td>
                            <td class="text-nowrap">{{ Format::durasi($d->duration_minutes ?? $d->elapsedMinutes()) }}</td>
                            <td>
                                {{ $d->reason->description }}
                                <span class="badge text-bg-light border">{{ $d->reason->category }}</span>
                                @if ($d->action_taken && $d->action_taken !== $d->reason->description)
                                    <div class="small text-muted">{{ $aktif ? 'Catatan' : 'Solusi' }}: {{ $d->action_taken }}</div>
                                @endif
                            </td>
                            @if ($bisaTutup)
                                <td class="text-end">
                                    @if ($aktif)
                                        <button type="button" class="btn btn-sm btn-success text-nowrap" data-buka-modal="modal-selesai-downtime"
                                            data-aksi="{{ route('downtime.resolve', $d) }}" data-id="{{ $d->id }}" data-mesin="{{ $d->mesin->name }}">
                                            Selesaikan
                                        </button>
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

@if ($bisaTutup)
    @php
        $bukaUlang = old('_form') === 'selesai-downtime';
        $idLama = (int) old('_downtime');
    @endphp
    <x-modal id="modal-selesai-downtime" judul="Selesaikan Downtime Mesin" :buka="$bukaUlang"
        deskripsi="Mesin akan ditandai kembali berjalan (RUNNING).">
        <form method="POST" action="{{ $bukaUlang && $idLama ? route('downtime.resolve', $idLama) : '#' }}" data-form-selesai-downtime data-kirim-sekali>
            @csrf
            @method('PUT')
            <input type="hidden" name="_form" value="selesai-downtime">
            <input type="hidden" name="_downtime" value="{{ $bukaUlang ? $idLama : '' }}" data-isi-id>
            <x-bidang label="Tindakan Perbaikan" for="action-taken" name="action_taken">
                <textarea id="action-taken" name="action_taken" rows="3" required minlength="3" maxlength="1000"
                    placeholder="Tuliskan tindakan yang dilakukan untuk memperbaiki mesin"
                    @class(['form-control', 'is-invalid' => $errors->has('action_taken')])
                    data-isi-awal="Perbaikan selesai dan mesin telah siap beroperasi kembali.">{{ $bukaUlang ? old('action_taken') : 'Perbaikan selesai dan mesin telah siap beroperasi kembali.' }}</textarea>
            </x-bidang>
            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" data-label-sibuk="Menyimpan...">Simpan</button>
            </div>
        </form>
    </x-modal>
@endif
