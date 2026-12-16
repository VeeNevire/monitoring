@props(['status'])
<span class="inline-flex items-center gap-2 text-kecil font-medium text-tinta">
    <x-lampu :tingkat="$status->andon()" />
    {{ $status->label() }}
</span>
