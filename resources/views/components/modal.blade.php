@props(['id', 'judul', 'deskripsi' => null, 'buka' => false, 'lebar' => null])
@php
    $ukuran = match ($lebar) {
        'max-w-md', 'max-w-sm' => '',
        'max-w-2xl', 'max-w-3xl', 'max-w-xl' => 'modal-lg',
        default => '',
    };
@endphp
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-judul" aria-hidden="true" @if ($buka) data-buka-awal @endif>
    <div class="modal-dialog modal-dialog-scrollable {{ $ukuran }}">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="{{ $id }}-judul">{{ $judul }}</h5>
                    @if ($deskripsi)
                        <small class="text-muted" data-modal-deskripsi>{{ $deskripsi }}</small>
                    @endif
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
