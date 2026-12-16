@props(['tingkat' => null])
@php
    $warna = match ($tingkat) {
        'hijau' => 'bg-andon-hijau',
        'kuning' => 'bg-andon-kuning',
        'merah' => 'bg-andon-merah',
        'biru' => 'bg-sinyal',
        default => 'bg-baja',
    };
@endphp
{{-- Lampu andon kecil berbentuk segmen menara sinyal. --}}
<span aria-hidden="true" {{ $attributes->class(['inline-block h-2.5 w-3.5 shrink-0 rounded-[2px]', $warna]) }}></span>
