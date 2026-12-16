{{-- Kerangka halaman galat. $kode, $judul, $pesan. --}}
<x-layouts.dasar :judul="$judul" kelas-body="min-h-svh bg-permukaan text-tinta">
    <main class="flex min-h-svh items-center justify-center px-4 py-16">
        <div class="w-full max-w-md animate-muncul rounded-kartu border border-garis bg-putih p-8 text-center shadow-sm">
            <x-logo class="mx-auto h-10 w-6 text-tinta" />
            <p class="angka mt-6 text-[3rem] font-extrabold leading-none font-stretch-semi-expanded">{{ $kode }}</p>
            <h1 class="mt-3 text-h3 font-bold">{{ $judul }}</h1>
            <p class="mt-2 text-tinta-2">{{ $pesan }}</p>
            <div class="mt-8 flex flex-wrap justify-center gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="tombol-utama">Kembali ke dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="tombol-utama">Masuk</a>
                    <a href="{{ route('landing') }}" class="tombol-garis">Halaman awal</a>
                @endauth
            </div>
        </div>
    </main>
</x-layouts.dasar>
