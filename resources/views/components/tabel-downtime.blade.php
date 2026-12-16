@props(['downtimes', 'judul' => 'Downtime', 'keterangan' => null, 'bisaTutup' => false, 'index' => 0])
{{-- Tabel catatan downtime; downtime terbuka bisa diselesaikan lewat dialog. --}}
@use('App\Enums\DowntimeStatus')
@use('App\Support\Format')
<x-kartu :index="$index" {{ $attributes }}>
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-[15px] font-semibold tracking-tight">{{ $judul }}</h2>
            @if ($keterangan)
                <p class="mt-0.5 text-[12px] text-tinta-2">{{ $keterangan }}</p>
            @endif
        </div>
        {{ $aksi ?? '' }}
    </div>

    @if ($downtimes->isEmpty())
        <x-kosong pesan="Belum ada downtime tercatat." tinggi="h-40" />
    @else
        <div class="-mx-5 overflow-x-auto">
            <table class="w-full min-w-[42rem] border-collapse text-left text-kecil">
                <thead>
                    <tr class="border-b border-garis text-tinta-2">
                        <th scope="col" class="py-2.5 pl-5 pr-3 font-medium">Mesin</th>
                        <th scope="col" class="px-3 py-2.5 font-medium">Mulai</th>
                        <th scope="col" class="px-3 py-2.5 font-medium">Selesai</th>
                        <th scope="col" class="px-3 py-2.5 font-medium">Durasi</th>
                        <th scope="col" class="px-3 py-2.5 font-medium">Penyebab / Tindakan</th>
                        @if ($bisaTutup)
                            <th scope="col" class="py-2.5 pl-3 pr-5 text-right font-medium"><span class="sr-only">Aksi</span></th>
                        @endif
                    </tr>
                </thead>
                <tbody class="angka divide-y divide-garis">
                    @foreach ($downtimes as $d)
                        @php $aktif = $d->status === DowntimeStatus::Open; @endphp
                        <tr @class(['bg-andon-merah/[0.06]' => $aktif])>
                            <td class="py-3 pl-5 pr-3">
                                <span class="flex items-center gap-2 font-semibold">
                                    @if ($aktif)
                                        <x-lampu tingkat="merah" class="animate-pulse" />
                                    @endif
                                    {{ $d->mesin->name }}
                                </span>
                                <span class="block text-[11px] text-tinta-2">{{ $d->mesin->code }}</span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3">{{ Format::tanggalPendek($d->start_time) }}, {{ Format::jamMenit($d->start_time) }}</td>
                            <td class="whitespace-nowrap px-3 py-3">
                                @if ($aktif)
                                    <span class="inline-flex items-center gap-1 font-semibold text-andon-merah">
                                        <span class="size-1.5 rounded-full bg-andon-merah"></span>
                                        Masih berhenti
                                    </span>
                                @else
                                    {{ $d->end_time ? Format::jamMenit($d->end_time) : '—' }}
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-3">{{ Format::durasi($d->duration_minutes ?? $d->elapsedMinutes()) }}</td>
                            <td class="px-3 py-3">
                                <span class="font-medium text-tinta">{{ $d->reason->description }}</span>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full bg-abu px-2 py-0.5 text-[0.7rem] text-tinta-2">{{ $d->reason->category }}</span>
                                    @if ($d->action_taken && $d->action_taken !== $d->reason->description)
                                        <span class="text-[11px] italic text-tinta-2">{{ $aktif ? 'Catatan' : 'Solusi' }}: {{ $d->action_taken }}</span>
                                    @endif
                                </div>
                            </td>
                            @if ($bisaTutup)
                                <td class="py-3 pl-3 pr-5 text-right">
                                    @if ($aktif)
                                        <button type="button" data-buka-modal="modal-selesai-downtime"
                                            data-aksi="{{ route('downtime.resolve', $d) }}" data-id="{{ $d->id }}" data-mesin="{{ $d->mesin->name }}"
                                            class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-full bg-tinta px-3 py-1.5 font-semibold text-putih hover:bg-panel">
                                            <x-ikon name="circle-check" class="size-3.5" />
                                            Selesaikan downtime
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
    <x-modal id="modal-selesai-downtime" judul="Selesaikan Downtime Mesin" lebar="max-w-md" :buka="$bukaUlang"
        deskripsi="Mesin akan ditandai kembali berjalan (RUNNING).">
        <form method="POST" action="{{ $bukaUlang && $idLama ? route('downtime.resolve', $idLama) : '#' }}" class="space-y-4" data-form-selesai-downtime data-kirim-sekali>
            @csrf
            @method('PUT')
            <input type="hidden" name="_form" value="selesai-downtime">
            <input type="hidden" name="_downtime" value="{{ $bukaUlang ? $idLama : '' }}" data-isi-id>
            <x-bidang label="Tindakan Perbaikan (Action Taken)" for="action-taken" name="action_taken">
                <textarea id="action-taken" name="action_taken" rows="3" required minlength="3" maxlength="1000"
                    placeholder="Deskripsikan tindakan yang telah dilakukan untuk memperbaiki mesin..."
                    @error('action_taken') aria-invalid="true" @enderror
                    class="kolom text-kecil" data-isi-awal="Perbaikan selesai dan mesin telah siap beroperasi kembali.">{{ $bukaUlang ? old('action_taken') : 'Perbaikan selesai dan mesin telah siap beroperasi kembali.' }}</textarea>
            </x-bidang>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" data-tutup-modal class="cursor-pointer rounded-full px-4 py-2 text-kecil font-semibold text-tinta-2 hover:bg-abu">Batal</button>
                <button type="submit" class="cursor-pointer rounded-full bg-sinyal px-4 py-2 text-kecil font-semibold text-putih hover:bg-sinyal-tua disabled:opacity-60" data-label-sibuk="Menyimpan…">Konfirmasi Selesai</button>
            </div>
        </form>
    </x-modal>
@endif
