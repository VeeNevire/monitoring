@if ($paginator->hasPages())
    <nav class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-garis pt-4 text-kecil" aria-label="Navigasi halaman">
        <p class="angka text-tinta-2">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</p>
        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="tombol-garis cursor-not-allowed opacity-50"><x-ikon name="chevron-left" class="size-3.5" /> Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="tombol-garis" rel="prev"><x-ikon name="chevron-left" class="size-3.5" /> Sebelumnya</a>
            @endif
            <span class="angka px-1 text-tinta-2">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="tombol-garis" rel="next">Berikutnya <x-ikon name="chevron-right" class="size-3.5" /></a>
            @else
                <span class="tombol-garis cursor-not-allowed opacity-50">Berikutnya <x-ikon name="chevron-right" class="size-3.5" /></span>
            @endif
        </div>
    </nav>
@endif
