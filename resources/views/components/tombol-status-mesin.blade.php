@props(['mesin', 'ringkas' => false])
{{-- Satu tombol aksi cepat untuk mengubah status mesin. --}}
<div class="relative inline-block text-left" data-dropdown>
    <button type="button" data-dropdown-tombol aria-haspopup="menu" aria-expanded="false" title="Ubah Status Mesin"
        @class([
            'inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-garis bg-putih px-2.5 py-1 text-[12px] font-semibold text-tinta hover:bg-abu' => $ringkas,
            'inline-flex cursor-pointer items-center gap-2 rounded-full border border-garis bg-putih px-4 py-2 text-kecil font-semibold text-tinta hover:border-tinta hover:bg-abu' => ! $ringkas,
        ])>
        <x-ikon name="refresh-cw" class="size-3.5" />
        <span>Ubah Status</span>
        <x-ikon name="chevron-down" class="size-3.5 text-tinta-2" />
    </button>
    <div role="menu" data-dropdown-menu hidden class="absolute right-0 z-30 mt-1.5 w-52 overflow-hidden rounded-2xl border border-garis bg-putih p-1.5 shadow-lg">
        @foreach ([\App\Enums\MachineStatus::Running, \App\Enums\MachineStatus::Idle, \App\Enums\MachineStatus::Maintenance, \App\Enums\MachineStatus::Downtime] as $pilihan)
            @php $aktif = $pilihan === $mesin->status; @endphp
            <form method="POST" action="{{ route('mesin.status', $mesin) }}" data-kirim-sekali>
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ $pilihan->value }}">
                <button type="submit" role="menuitem" @disabled($aktif)
                    @class([
                        'flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-kecil transition-colors',
                        'bg-sinyal/10 font-semibold text-sinyal' => $aktif,
                        'cursor-pointer text-tinta hover:bg-permukaan' => ! $aktif,
                    ])>
                    <x-lampu :tingkat="$pilihan->andon()" />
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold leading-tight">{{ $pilihan->value }}</span>
                        <span class="block text-[11px] text-tinta-2">{{ $pilihan->description() }}</span>
                    </span>
                </button>
            </form>
        @endforeach
    </div>
</div>
