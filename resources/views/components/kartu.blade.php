@props(['judul' => null, 'keterangan' => null, 'index' => 0])
<div {{ $attributes->class(['card mb-3']) }}>
    @if ($judul || isset($aksi))
        <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h6 mb-0">{{ $judul }}</h2>
                @if ($keterangan)
                    <small class="text-muted">{{ $keterangan }}</small>
                @endif
            </div>
            {{ $aksi ?? '' }}
        </div>
    @endif
    <div class="card-body">
        {{ $slot }}
    </div>
</div>
