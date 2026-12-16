@props(['judul' => null, 'keterangan' => null, 'index' => 0])
{{-- Panel putih dashboard. Muncul pelan berurutan sesuai index. --}}
<section {{ $attributes->class(['min-w-0 animate-muncul rounded-[1.25rem] border border-garis bg-putih p-5']) }} style="animation-delay: {{ $index * 40 }}ms">
    @if ($judul || isset($aksi))
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-[15px] font-semibold tracking-tight">{{ $judul }}</h2>
                @if ($keterangan)
                    <p class="mt-0.5 text-[12px] text-tinta-2">{{ $keterangan }}</p>
                @endif
            </div>
            {{ $aksi ?? '' }}
        </div>
    @endif
    {{ $slot }}
</section>
