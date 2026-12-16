@props(['judul', 'deskripsi' => null])
<div class="mb-6 flex animate-muncul flex-wrap items-end justify-between gap-4 pt-2">
    <div>
        <h1 class="text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">{{ $judul }}</h1>
        @if ($deskripsi)
            <p class="mt-1 max-w-prose text-[13.5px] text-tinta-2">{{ $deskripsi }}</p>
        @endif
    </div>
    @isset($aksi)
        <div class="flex flex-wrap items-center gap-2">{{ $aksi }}</div>
    @endisset
</div>
