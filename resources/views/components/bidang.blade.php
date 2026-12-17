@props(['label', 'for', 'name' => null, 'bag' => 'default'])
@php
    $pesan = $name ? $errors->getBag($bag)->first($name) : null;
@endphp
<div {{ $attributes->class(['mb-3']) }}>
    <label for="{{ $for }}" class="form-label">{{ $label }}</label>
    {{ $slot }}
    @if ($pesan)
        <div id="{{ $for }}-salah" class="invalid-feedback d-block" data-pesan-salah>{{ $pesan }}</div>
    @endif
</div>
