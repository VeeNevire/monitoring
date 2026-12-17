@props(['judul' => null, 'menu' => null, 'segar' => 15])
{{-- Kerangka halaman aplikasi: sidebar, navbar, dan konten. $segar: detik antar pembaruan otomatis (null = mati). --}}
@use('App\Support\Format')
@use('App\Support\WorkdayClock')
@php
    $pengguna = auth()->user();
    $hari = WorkdayClock::progress();
@endphp
<x-layouts.dasar :judul="$judul">
    <div @if ($segar) data-segar-interval="{{ $segar }}" @endif>
        {{-- Sidebar: tetap di layar besar, offcanvas di layar kecil. --}}
        <div class="offcanvas-lg offcanvas-start sidebar bg-dark text-white" tabindex="-1" id="sidebar" aria-labelledby="sidebar-judul">
            <div class="offcanvas-header border-bottom border-secondary">
                <h5 class="offcanvas-title" id="sidebar-judul">Menu</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
            </div>
            <div class="offcanvas-body p-0 w-100">
                <div id="segar-sidebar" data-segar class="w-100">
                    @include('partials.sidebar', ['menuAktif' => $menu])
                </div>
            </div>
        </div>

        <div class="konten">
            <nav class="navbar navbar-light bg-white border-bottom sticky-top">
                <div class="container-fluid">
                    <button class="btn btn-outline-secondary d-lg-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu">
                        <x-ikon name="menu" />
                    </button>
                    <div class="me-auto lh-sm">
                        <div class="fw-semibold small">{{ Format::tanggalPanjang() }}</div>
                        <div class="text-muted small">{{ $hari['label'] }}, {{ $hari['jam'] }}</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div id="segar-status-lini" data-segar>
                            @include('partials.status-lini')
                        </div>
                        <div id="segar-notifikasi" data-segar>
                            @include('partials.notifikasi')
                        </div>
                        @include('partials.menu-pengguna', ['pengguna' => $pengguna])
                    </div>
                </div>
            </nav>

            <main class="container-fluid py-3">
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.dasar>
