@props(['status'])
@php
    $warna = match ($status->andon()) {
        'hijau' => 'text-bg-success',
        'kuning' => 'text-bg-warning',
        'merah' => 'text-bg-danger',
        default => 'text-bg-secondary',
    };
@endphp
<span class="badge {{ $warna }}">{{ $status->label() }}</span>
