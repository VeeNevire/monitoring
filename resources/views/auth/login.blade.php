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
<x-layouts.dasar judul="Masuk" kelas-body="bg-putih text-tinta">
    <div class="grid min-h-svh lg:grid-cols-2">
        {{-- Panel mesin --}}
        <div class="relative hidden p-4 lg:block">
            <div class="panel-garis relative flex h-full flex-col justify-between overflow-hidden rounded-[2rem_6rem_2rem_2rem] p-10 text-putih">
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5 self-start">
                    <x-logo class="h-7 w-4 text-putih" />
                    <span class="font-extrabold font-stretch-expanded">Monitoring Produksi</span>
                </a>
                <div class="mx-auto w-full max-w-[34rem]">
                    @include('partials.mesin-press', ['kode' => 'PRS-01', 'counter' => '393', 'lampu' => 'hijau', 'jalan' => true])
                </div>
                <p class="max-w-[30ch] text-h3 font-bold leading-snug">Setiap proses dimulai dari kondisi mesin yang jelas.</p>
            </div>
        </div>

        {{-- Form --}}
        <main class="flex flex-col px-4 py-6 sm:px-10">
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-2 self-start rounded-full px-3 py-1.5 text-kecil font-medium text-tinta-2 ring-1 ring-garis hover:text-tinta">
                <x-ikon name="arrow-left" class="size-4" />
                Halaman awal
            </a>

            <div class="mx-auto my-auto w-full max-w-[28rem] animate-muncul py-10">
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5 lg:hidden">
                    <x-logo />
                    <span class="font-extrabold font-stretch-expanded">Monitoring Produksi</span>
                </a>
                <h1 class="mt-8 text-h2 font-extrabold font-stretch-semi-expanded lg:mt-0">Masuk Sistem</h1>
                <p class="mt-2 text-tinta-2">Masuk dengan nama pengguna atau email yang terdaftar.</p>

                @if ($tampilkanDemo)
                    <div class="mt-6 rounded-2xl border border-garis bg-permukaan/50 p-3">
                        <p class="flex items-center gap-1.5 text-[11.5px] font-semibold text-tinta-2">
                            <x-ikon name="sparkles" class="size-3.5 text-sinyal" />
                            Pilih Akun Demo Seeder:
                        </p>
                        <div class="mt-2 grid grid-cols-2 gap-1.5 sm:grid-cols-4" data-akun-demo>
                            @foreach ($akunDemo as $akun)
                                <button type="button" data-username="{{ $akun['username'] }}" data-password="password123" aria-pressed="{{ $usernameAwal === $akun['username'] ? 'true' : 'false' }}"
                                    class="cursor-pointer rounded-lg bg-putih px-2.5 py-1.5 text-center text-[12px] font-semibold text-tinta-2 ring-1 ring-garis transition-all hover:text-tinta aria-pressed:bg-sinyal aria-pressed:text-putih aria-pressed:shadow-sm aria-pressed:ring-sinyal">
                                    {{ $akun['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4" data-kirim-sekali>
                    @csrf
                    <label class="block text-kecil font-medium">
                        Nama pengguna atau Email
                        <input type="text" name="username" autocomplete="username" value="{{ $usernameAwal }}" placeholder="operator / admin" required autofocus
                            class="kolom py-3" @error('username') aria-invalid="true" aria-describedby="salah-username" @enderror data-input-username>
                        @error('username')
                            <span id="salah-username" class="mt-1.5 block text-andon-merah">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="block text-kecil font-medium">
                        Kata sandi
                        <span class="relative block">
                            <input type="password" name="password" autocomplete="current-password" value="{{ $tampilkanDemo && ! $errors->any() ? 'password123' : '' }}" placeholder="••••••••" required
                                class="kolom py-3 pr-12" @error('password') aria-invalid="true" @enderror data-input-sandi>
                            <button type="button" data-lihat-sandi aria-label="Tampilkan kata sandi"
                                class="absolute right-2 top-1/2 mt-[3px] flex size-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-tinta-2 hover:bg-abu hover:text-tinta">
                                <x-ikon name="eye" class="size-4" data-ikon-lihat />
                                <x-ikon name="eye-off" class="hidden size-4" data-ikon-sembunyi />
                            </button>
                        </span>
                        @error('password')
                            <span class="mt-1.5 block text-andon-merah">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="flex items-center gap-2 text-kecil text-tinta-2">
                        <input type="checkbox" name="remember" value="1" class="size-4 rounded border-garis accent-sinyal" @checked(old('remember'))>
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-full bg-sinyal py-3 font-semibold text-putih shadow-[0_8px_20px_rgb(31_91_216/0.25)] hover:bg-sinyal-tua disabled:opacity-60" data-label-sibuk="Memverifikasi…">
                        <x-ikon name="log-in" class="size-4" />
                        Masuk ke Dashboard
                    </button>
                </form>

                <div class="mt-6 flex items-center gap-2 rounded-2xl bg-abu px-4 py-3 text-kecil text-tinta-2">
                    <x-ikon name="shield-check" class="size-4 text-andon-hijau" />
                    <span>Sesi masuk diamankan dengan cookie terenkripsi dan perlindungan CSRF.</span>
                </div>
            </div>
        </main>
    </div>
</x-layouts.dasar>
