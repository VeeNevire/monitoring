@props(['judul' => null, 'menu' => null, 'segar' => 15])
{{-- Kerangka halaman aplikasi: sidebar, bar atas, dan konten. $segar: detik antar pembaruan otomatis (null = mati). --}}
@use('App\Support\Format')
@use('App\Support\WorkdayClock')
@php
    $pengguna = auth()->user();
    $hari = WorkdayClock::progress();
@endphp
<x-layouts.dasar :judul="$judul" kelas-body="min-h-svh bg-permukaan text-tinta">
    <div data-shell @if ($segar) data-segar-interval="{{ $segar }}" @endif>
        <aside id="sidebar" data-sidebar
            class="fixed inset-y-0 left-0 z-40 hidden border-r border-garis bg-putih py-5 transition-[width] duration-300 ease-out lg:block {{ $shellSidebarCiut ? 'w-[76px] px-3' : 'w-64 px-4' }}"
            data-ciut="{{ $shellSidebarCiut ? '1' : '0' }}">
            <div id="segar-sidebar" data-segar class="h-full">
                @include('partials.sidebar', ['ciut' => $shellSidebarCiut, 'bisaCiut' => true, 'menuAktif' => $menu])
            </div>
        </aside>

        {{-- Laci menu untuk layar kecil --}}
        <div data-laci hidden class="lg:hidden">
            <div data-tutup-laci class="fixed inset-0 z-40 bg-tinta/30"></div>
            <aside role="dialog" aria-label="Menu" class="fixed inset-y-0 left-0 z-50 w-72 bg-putih px-4 py-5 shadow-2xl">
                <button type="button" aria-label="Tutup menu" data-tutup-laci class="absolute right-4 top-6 z-10 cursor-pointer rounded-lg p-1.5 text-tinta-2 hover:bg-permukaan">
                    <x-ikon name="x" class="size-4" />
                </button>
                <div id="segar-laci" data-segar class="h-full">
                    @include('partials.sidebar', ['ciut' => false, 'bisaCiut' => false, 'menuAktif' => $menu])
                </div>
            </aside>
        </div>

        <div data-konten class="transition-[padding] duration-300 ease-out {{ $shellSidebarCiut ? 'lg:pl-[76px]' : 'lg:pl-64' }}">
            <header class="sticky top-0 z-30 border-b border-garis bg-permukaan/85 backdrop-blur-md">
                <div class="mx-auto flex max-w-[1480px] items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
                    <button type="button" aria-label="Buka menu" aria-expanded="false" data-buka-laci class="flex size-10 cursor-pointer items-center justify-center rounded-xl border border-garis bg-putih lg:hidden">
                        <x-ikon name="menu" class="size-5" />
                    </button>
                    <div class="min-w-0">
                        <p class="truncate text-[14px] font-semibold">{{ Format::tanggalPanjang() }}</p>
                        <p class="angka truncate text-[12px] text-tinta-2">{{ $hari['label'] }}, {{ $hari['jam'] }}</p>
                    </div>
                    <div class="ml-auto flex items-center gap-2">
                        <div id="segar-status-lini" data-segar>
                            @include('partials.status-lini')
                        </div>
                        <div id="segar-notifikasi" data-segar>
                            @include('partials.notifikasi')
                        </div>
                        @include('partials.menu-pengguna', ['pengguna' => $pengguna])
                    </div>
                </div>
            </header>

            <main class="px-4 pb-12 pt-6 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-[1480px]">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</x-layouts.dasar>
