{{-- Kerangka halaman galat. $kode, $judul, $pesan. --}}
<x-layouts.dasar :judul="$judul">
    <main class="container d-flex align-items-center justify-content-center" style="min-height: 100vh">
        <div class="card text-center" style="max-width: 420px">
            <div class="card-body p-4">
                <div class="display-4 fw-bold text-secondary">{{ $kode }}</div>
                <h1 class="h4">{{ $judul }}</h1>
                <p class="text-muted">{{ $pesan }}</p>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary">Kembali ke dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary">Masuk</a>
                    <a href="{{ route('landing') }}" class="btn btn-outline-secondary">Halaman awal</a>
                @endauth
            </div>
        </div>
    </main>
</x-layouts.dasar>
