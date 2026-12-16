@props(['id', 'judul', 'deskripsi' => null, 'buka' => false, 'lebar' => 'max-w-lg'])
{{-- Dialog modal untuk form CRUD. Dibuka dengan tombol [data-buka-modal="id"]. --}}
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-judul" @if ($buka) data-buka-awal @endif
    class="m-auto max-h-[90svh] w-[calc(100%-2rem)] {{ $lebar }} overflow-hidden rounded-kartu border border-garis bg-putih p-0 text-tinta shadow-xl open:flex open:flex-col">
    <div class="flex items-start justify-between gap-4 border-b border-garis px-6 py-4">
        <div class="min-w-0">
            <h2 id="{{ $id }}-judul" class="text-[16px] font-extrabold font-stretch-semi-expanded text-tinta">{{ $judul }}</h2>
            @if ($deskripsi)
                <p class="mt-0.5 text-kecil text-tinta-2" data-modal-deskripsi>{{ $deskripsi }}</p>
            @endif
        </div>
        <button type="button" data-tutup-modal aria-label="Tutup modal"
            class="flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-tinta-2 hover:bg-permukaan hover:text-tinta">
            <x-ikon name="x" class="size-4" />
        </button>
    </div>
    <div class="overflow-y-auto px-6 py-5">
        {{ $slot }}
    </div>
</dialog>
