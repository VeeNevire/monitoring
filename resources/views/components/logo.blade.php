@props(['class' => null])
{{-- Tanda: menara lampu tiga warna. --}}
<svg viewBox="0 0 16 28" width="16" height="28" {{ $attributes->class([$class]) }} aria-hidden="true">
    <rect x="1" y="0" width="14" height="7" rx="1.5" fill="#dc3545" />
    <rect x="1" y="8" width="14" height="7" rx="1.5" fill="#ffc107" />
    <rect x="1" y="16" width="14" height="7" rx="1.5" fill="#198754" />
    <rect x="7" y="23" width="2" height="5" fill="currentColor" />
</svg>
