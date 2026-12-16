<div class="relative" data-dropdown>
    <button type="button" data-dropdown-tombol aria-expanded="false" aria-haspopup="menu"
        class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-garis bg-putih py-1 pl-1 pr-2.5 transition-colors hover:bg-permukaan">
        <span class="flex size-8 items-center justify-center rounded-lg bg-sinyal/10 text-[12px] font-semibold text-sinyal">{{ $pengguna->role->shortLabel() }}</span>
        <span class="hidden text-left leading-tight sm:block">
            <span class="block max-w-[130px] truncate text-[12.5px] font-medium">{{ $pengguna->full_name }}</span>
            <span class="block text-[11px] text-tinta-2">{{ $pengguna->role->label() }}</span>
        </span>
        <x-ikon name="chevron-down" class="hidden size-3.5 text-tinta-2 transition-transform sm:block" />
    </button>
    <div role="menu" data-dropdown-menu hidden class="absolute right-0 z-40 mt-2 w-64 origin-top-right animate-toast rounded-2xl border border-garis bg-putih p-2 shadow-[0_20px_50px_-20px_rgba(0,0,0,0.3)]">
        <div class="px-3 py-2.5">
            <p class="text-[13px] font-semibold">{{ $pengguna->full_name }}</p>
            <p class="text-[11.5px] text-tinta-2">{{ $pengguna->email ?: '@'.$pengguna->username }}</p>
            <div class="mt-2 flex items-center gap-1.5 rounded-md bg-abu px-2 py-1 text-[11px] font-medium text-tinta-2">
                <x-ikon name="shield" class="size-3 text-sinyal" />
                <span>Role: {{ $pengguna->role->value }}</span>
            </div>
        </div>
        <div class="my-1 h-px bg-black/5"></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" role="menuitem" class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-[13px] text-andon-merah transition-colors hover:bg-andon-merah/5">
                <x-ikon name="log-out" class="size-4" />
                Keluar
            </button>
        </form>
    </div>
</div>
