@props(['class' => 'h-7 w-4'])
{{-- Tanda: menara andon tiga segmen. --}}
<svg viewBox="0 0 16 28" class="{{ $class }}" aria-hidden="true">
    <rect x="1" y="0" width="14" height="7" rx="1.5" class="fill-andon-merah" />
    <rect x="1" y="8" width="14" height="7" rx="1.5" class="fill-andon-kuning" />
    <rect x="1" y="16" width="14" height="7" rx="1.5" class="fill-andon-hijau" />
    <rect x="7" y="23" width="2" height="5" class="fill-current" />
</svg>
