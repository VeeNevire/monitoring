@props(['judul', 'deskripsi' => null])
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 mb-0">{{ $judul }}</h1>
        @if ($deskripsi)
            <p class="text-muted small mb-0">{{ $deskripsi }}</p>
        @endif
    </div>
    @isset($aksi)
        <div class="d-flex flex-wrap gap-2">{{ $aksi }}</div>
    @endisset
</div>
