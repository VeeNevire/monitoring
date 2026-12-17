@php
    // Akun demo hasil seeder hanya ditampilkan di luar produksi.
    $tampilkanDemo = ! app()->isProduction();
    $akunDemo = [
        ['username' => 'operator', 'label' => 'Operator'],
        ['username' => 'supervisor', 'label' => 'Supervisor'],
        ['username' => 'manager', 'label' => 'Manajer'],
        ['username' => 'admin', 'label' => 'Admin'],
    ];
    $usernameAwal = old('username', $tampilkanDemo ? 'operator' : '');
@endphp
<x-layouts.dasar judul="Masuk">
    <main class="container d-flex align-items-center justify-content-center py-5" style="min-height: 100vh">
        <div style="width: 100%; max-width: 400px">
            <div class="text-center mb-3">
                <a href="{{ route('landing') }}" class="text-decoration-none text-body d-inline-flex align-items-center gap-2">
                    <x-logo />
                    <span class="fs-4 fw-bold">Monitoring Produksi</span>
                </a>
            </div>

            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-1">Masuk</h1>
                    <p class="text-muted small">Gunakan username atau email yang terdaftar.</p>

                    @if ($tampilkanDemo)
                        <div class="mb-3">
                            <div class="small text-muted mb-1">Akun demo:</div>
                            <div class="btn-group btn-group-sm w-100" role="group" aria-label="Akun demo" data-akun-demo>
                                @foreach ($akunDemo as $akun)
                                    <button type="button" class="btn {{ $usernameAwal === $akun['username'] ? 'btn-primary' : 'btn-outline-primary' }}"
                                        data-username="{{ $akun['username'] }}" data-password="password123"
                                        aria-pressed="{{ $usernameAwal === $akun['username'] ? 'true' : 'false' }}">{{ $akun['label'] }}</button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.store') }}" data-kirim-sekali>
                        @csrf
                        <div class="mb-3">
                            <label for="username" class="form-label">Username atau email</label>
                            <input type="text" id="username" name="username" autocomplete="username" value="{{ $usernameAwal }}" required autofocus
                                @class(['form-control', 'is-invalid' => $errors->has('username')]) data-input-username>
                            @error('username')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Kata sandi</label>
                            <div class="input-group">
                                <input type="password" id="password" name="password" autocomplete="current-password" value="{{ $tampilkanDemo && ! $errors->any() ? 'password123' : '' }}" required
                                    @class(['form-control', 'is-invalid' => $errors->has('password')]) data-input-sandi>
                                <button type="button" class="btn btn-outline-secondary" data-lihat-sandi aria-label="Tampilkan kata sandi">Lihat</button>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember" @checked(old('remember'))>
                            <label class="form-check-label" for="remember">Ingat saya</label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100" data-label-sibuk="Memproses...">Masuk ke Dashboard</button>
                    </form>
                </div>
            </div>

            <p class="text-center mt-3 small"><a href="{{ route('landing') }}">Kembali ke halaman awal</a></p>
        </div>
    </main>
</x-layouts.dasar>
