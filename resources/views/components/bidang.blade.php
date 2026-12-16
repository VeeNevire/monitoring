@props(['label', 'for', 'name' => null, 'bag' => 'default'])
@php
    $pesan = $name ? $errors->getBag($bag)->first($name) : null;
@endphp
<label for="{{ $for }}" {{ $attributes->class(['block text-kecil font-medium']) }}>
    {{ $label }}
    {{ $slot }}
    @if ($pesan)
        <span id="{{ $for }}-salah" class="mt-1.5 block text-andon-merah" data-pesan-salah>{{ $pesan }}</span>
    @endif
</label>
