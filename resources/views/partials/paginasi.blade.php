@if ($paginator->hasPages())
    <nav class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3" aria-label="Navigasi halaman">
        <small class="text-muted">Menampilkan {{ $paginator->firstItem() }}-{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</small>
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                <a class="page-link" href="{{ $paginator->previousPageUrl() ?? '#' }}" rel="prev">Sebelumnya</a>
            </li>
            <li class="page-item disabled"><span class="page-link">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span></li>
            <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                <a class="page-link" href="{{ $paginator->nextPageUrl() ?? '#' }}" rel="next">Berikutnya</a>
            </li>
        </ul>
    </nav>
@endif
