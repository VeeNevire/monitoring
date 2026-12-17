@props(['tingkat' => null])
@php
    $warna = match ($tingkat) {
        'hijau' => 'bg-success',
        'kuning' => 'bg-warning',
        'merah' => 'bg-danger',
        'biru' => 'bg-primary',
        default => 'bg-secondary',
    };
@endphp
<span aria-hidden="true" {{ $attributes->class(['lampu', $warna]) }}></span>
