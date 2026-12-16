@props(['pesan' => 'Belum ada data.', 'tinggi' => 'h-48'])
<div class="{{ $tinggi }} flex flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-garis p-5 text-center text-tinta-2">
    <x-ikon name="inbox" class="size-5" />
    <p class="text-kecil">{{ $pesan }}</p>
</div>
