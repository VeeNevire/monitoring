{{-- Pemberitahuan sistem, produksi pending, dan kondisi mesin real-time. --}}
@use('App\Enums\NotificationType')
@php
    $totalNotif = $shellNotifikasi->count() + $shellAlertMesin->count() + ($shellPending ? 1 : 0);
    $kunciLokal = [...$shellAlertMesin->pluck('kunci')->all(), ...($shellPending ? [$shellPending['kunci']] : [])];
@endphp
<div class="relative" data-dropdown>
    <button type="button" data-dropdown-tombol aria-label="Pemberitahuan, {{ $totalNotif }} butir" aria-expanded="false"
        class="relative flex size-10 cursor-pointer items-center justify-center rounded-xl border border-garis bg-putih text-tinta/60 transition-colors hover:text-tinta">
        <x-ikon name="bell" class="size-[18px]" />
        @if ($totalNotif > 0)
            <span class="angka absolute -right-1 -top-1 flex min-w-[18px] items-center justify-center rounded-full bg-andon-merah px-1 text-[10px] font-bold leading-[18px] text-putih ring-2 ring-putih">{{ $totalNotif > 99 ? '99+' : $totalNotif }}</span>
        @endif
    </button>
    <div data-dropdown-menu hidden class="absolute right-0 z-40 mt-2 w-84 max-w-[calc(100vw-2rem)] origin-top-right animate-toast rounded-2xl border border-garis bg-putih p-2 shadow-[0_20px_50px_-20px_rgba(0,0,0,0.3)]">
        <div class="flex items-center justify-between border-b border-garis px-3 py-2">
            <div>
                <span class="text-[13px] font-semibold">Pemberitahuan</span>
                <span class="ml-2 text-[11px] text-tinta-2">{{ $totalNotif }} butir</span>
            </div>
            @if ($totalNotif > 0)
                <form method="POST" action="{{ route('notifikasi.read-all') }}">
                    @csrf
                    @foreach ($kunciLokal as $kunci)
                        <input type="hidden" name="kunci[]" value="{{ $kunci }}">
                    @endforeach
                    <button type="submit" class="inline-flex cursor-pointer items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-semibold text-sinyal hover:bg-sinyal/10">
                        <x-ikon name="check-check" class="size-3.5" />
                        Telah dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto pt-1">
            @if ($totalNotif === 0)
                <p class="px-3 py-4 text-center text-[12px] text-tinta-2">Semua notifikasi telah dibaca.</p>
            @endif

            @if ($shellPending)
                <div class="flex items-start gap-2.5 rounded-xl p-2.5 hover:bg-permukaan">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full bg-sinyal"></span>
                    <a href="{{ route('produksi.index') }}" class="min-w-0 flex-1">
                        <p class="text-[12.5px] font-medium leading-snug">{{ $shellPending['jumlah'] }} catatan produksi PENDING</p>
                        <p class="mt-0.5 text-[11px] text-tinta-2">Menunggu verifikasi Supervisor / Admin di menu Produksi.</p>
                    </a>
                    <form method="POST" action="{{ route('notifikasi.dismiss') }}">
                        @csrf
                        <input type="hidden" name="kunci" value="{{ $shellPending['kunci'] }}">
                        <button type="submit" title="Tandai telah dibaca" aria-label="Tandai telah dibaca" class="size-6 shrink-0 cursor-pointer rounded-full p-1 text-tinta-2 hover:bg-abu hover:text-tinta">
                            <x-ikon name="check" class="size-3.5" />
                        </button>
                    </form>
                </div>
            @endif

            @foreach ($shellNotifikasi as $n)
                <div class="flex items-start gap-2.5 rounded-xl p-2.5 hover:bg-permukaan">
                    <span @class([
                        'mt-1.5 size-2 shrink-0 rounded-full',
                        'bg-andon-merah' => $n->type === NotificationType::Alert,
                        'bg-andon-kuning' => $n->type === NotificationType::Warning,
                        'bg-andon-hijau' => $n->type === NotificationType::TargetAchieved,
                        'bg-sinyal' => $n->type === NotificationType::Info,
                    ])></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[12.5px] font-medium leading-snug">{{ $n->title }}</p>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-tinta-2">{{ $n->message }}</p>
                        <p class="angka mt-0.5 text-[10.5px] text-baja">{{ $n->created_at->format('d/m H.i') }}</p>
                    </div>
                    <form method="POST" action="{{ route('notifikasi.read', $n) }}">
                        @csrf
                        <button type="submit" title="Tandai sudah dibaca" aria-label="Tandai sudah dibaca" class="size-6 shrink-0 cursor-pointer rounded-full p-1 text-tinta-2 hover:bg-abu hover:text-tinta">
                            <x-ikon name="check" class="size-3.5" />
                        </button>
                    </form>
                </div>
            @endforeach

            @foreach ($shellAlertMesin as $b)
                <div class="flex items-start gap-2.5 rounded-xl p-2.5 hover:bg-permukaan">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $b['warna'] }}" aria-hidden="true"></span>
                    <a href="{{ route('mesin.index', ['mesin' => $b['mesin_id']]) }}" class="min-w-0 flex-1">
                        <span class="block text-[12.5px] font-medium leading-snug">{{ $b['judul'] }}</span>
                        <span class="mt-0.5 block text-[11px] text-tinta-2">{{ $b['isi'] }}</span>
                    </a>
                    <form method="POST" action="{{ route('notifikasi.dismiss') }}">
                        @csrf
                        <input type="hidden" name="kunci" value="{{ $b['kunci'] }}">
                        <button type="submit" title="Tandai telah dibaca" aria-label="Tandai telah dibaca" class="size-6 shrink-0 cursor-pointer rounded-full p-1 text-tinta-2 hover:bg-abu hover:text-tinta">
                            <x-ikon name="check" class="size-3.5" />
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>
