@use('App\Enums\MachineStatus')
@use('App\Support\Format')
@php
    $menuBagian = ['cuplikan' => 'Cuplikan', 'untuk-siapa' => 'Untuk siapa', 'kondisi-lini' => 'Kondisi lini', 'catat-downtime' => 'Catat downtime'];
    $modul = ['Status mesin', 'Output dan reject', 'Downtime', 'Target shift', 'OEE', 'Laporan'];
    $titikInspeksi = [
        ['id' => 'motor', 'no' => 1, 'nama' => 'Motor penggerak', 'x' => 420, 'y' => 18],
        ['id' => 'hidrolik', 'no' => 2, 'nama' => 'Silinder hidrolik', 'x' => 52, 'y' => 214],
        ['id' => 'dies', 'no' => 3, 'nama' => 'Dies', 'x' => 418, 'y' => 352],
        ['id' => 'counter', 'no' => 4, 'nama' => 'Counter output', 'x' => 566, 'y' => 196],
    ];
    $peran = [
        'operator' => ['label' => 'Operator', 'judul' => 'Operator shift', 'ringkas' => 'Mencatat apa yang terjadi di mesin, saat itu juga, dari tablet di lantai produksi.', 'tugas' => ['Catat output dan reject per shift atau per jam', 'Catat mesin berhenti beserta alasannya', 'Tutup catatan downtime saat mesin jalan lagi', 'Ubah status mesin ke maintenance']],
        'manajer' => ['label' => 'Manajer', 'judul' => 'Manajer produksi', 'ringkas' => 'Melihat apakah target tercapai, dan apa penyebabnya kalau tidak.', 'tugas' => ['Bandingkan output dengan target harian per lini', 'Lihat OEE per mesin dan keseluruhan', 'Unduh rekap produksi, downtime, dan OEE per periode', 'Dapat pemberitahuan saat target tercapai']],
    ];

    // Cuplikan dashboard
    $total = array_sum(array_column($perJam, 'aktual'));
    $targetTotal = array_sum(array_column($perJam, 'target'));
    $terendah = $perJam ? collect($perJam)->sortBy('aktual')->first() : null;
    $tercapai = collect($perJam)->filter(fn ($d) => $d['aktual'] >= $d['target'])->count();
    $targetJam = $perJam ? max(array_column($perJam, 'target')) : 0;
    $puncak = max([1, $targetJam * 1.2, ...array_column($perJam, 'aktual')]);
    $kasar = $puncak / 3;
    $pangkat = 10 ** floor(log10($kasar));
    $langkah = collect([1, 2, 2.5, 4, 5, 10])->map(fn ($k) => $k * $pangkat)->first(fn ($s) => $s >= $kasar);
    $atas = $langkah * 3;
@endphp
<x-layouts.dasar judul="Pantau mesin, output, dan OEE" :skrip="['resources/js/landing.js']" kelas-body="bg-putih text-tinta">
    <div class="min-h-svh overflow-x-clip">
        {{-- Header --}}
        <header class="sticky top-0 z-50 bg-transparent transition-[background-color,box-shadow,backdrop-filter] duration-300 data-[tergulir]:bg-putih/85 data-[tergulir]:shadow-[0_1px_0_var(--color-garis)] data-[tergulir]:backdrop-blur-md" data-header-landing>
            <div class="mx-auto flex max-w-[1240px] items-center justify-between gap-4 px-4 py-3.5 sm:px-8">
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                    <x-logo />
                    <span class="font-extrabold font-stretch-expanded">Monitoring Produksi</span>
                </a>
                <nav aria-label="Bagian halaman" class="hidden lg:block">
                    <ul class="flex items-center gap-1 rounded-full bg-abu/80 p-1 text-kecil font-medium ring-1 ring-garis/60">
                        @foreach ($menuBagian as $id => $label)
                            <li>
                                <a href="#{{ $id }}" data-menu-bagian="{{ $id }}"
                                    class="relative block rounded-full px-4 py-1.5 text-tinta-2 transition-colors hover:text-tinta aria-[current]:bg-putih aria-[current]:text-tinta aria-[current]:shadow-[0_1px_4px_rgb(19_37_68/0.12)]">{{ $label }}</a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
                <div class="flex items-center gap-2">
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="hidden items-center gap-2 rounded-full bg-tinta px-4 py-2 text-kecil font-semibold text-putih hover:bg-panel sm:inline-flex">
                        <x-ikon name="log-in" class="size-4" />
                        {{ auth()->check() ? 'Dashboard' : 'Masuk' }}
                    </a>
                    <button type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="menu-mobile" data-menu-mobile-tombol
                        class="flex size-10 cursor-pointer items-center justify-center rounded-full ring-1 ring-garis hover:bg-abu lg:hidden">
                        <x-ikon name="menu" class="size-5" data-ikon-buka />
                        <x-ikon name="x" class="hidden size-5" data-ikon-tutup />
                    </button>
                </div>
            </div>
            <nav id="menu-mobile" aria-label="Menu" hidden class="lg:hidden">
                <ul class="mx-auto max-w-[1240px] px-4 pb-5 sm:px-8">
                    @foreach ($menuBagian as $id => $label)
                        <li class="border-b border-garis">
                            <a href="#{{ $id }}" data-menu-bagian="{{ $id }}" data-tutup-menu-mobile class="flex items-center justify-between py-3.5 text-lead font-semibold text-tinta aria-[current]:text-sinyal">{{ $label }}</a>
                        </li>
                    @endforeach
                    <li class="pt-5 sm:hidden">
                        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="flex items-center justify-center gap-2 rounded-full bg-tinta py-3 font-semibold text-putih">
                            <x-ikon name="log-in" class="size-4" />
                            {{ auth()->check() ? 'Dashboard' : 'Masuk' }}
                        </a>
                    </li>
                </ul>
            </nav>
        </header>

        <main>
            {{-- Hero inspeksi --}}
            <section class="mx-auto grid max-w-[1240px] items-center gap-x-10 gap-y-12 px-4 pb-16 pt-8 sm:px-8 lg:grid-cols-12 lg:pb-24 lg:pt-12">
                <div class="lg:col-span-5">
                    <h1 class="animate-muncul text-[clamp(2.4rem,1.6rem+3vw,3.6rem)] font-extrabold leading-[1.03] tracking-[-0.02em] text-balance font-stretch-semi-expanded">
                        Lihat kondisi setiap mesin sebelum target meleset.
                    </h1>
                    <p class="mt-5 max-w-[32rem] animate-muncul text-lead text-tinta-2 [animation-delay:80ms]">
                        Status mesin, output, reject, dan downtime tiap shift tercatat di satu tempat, lengkap dengan OEE-nya. Klik titik bernomor pada mesin, atau hentikan mesinnya dan lihat OEE turun.
                    </p>
                    <div class="mt-8 flex animate-muncul flex-wrap items-center gap-x-6 gap-y-3 [animation-delay:160ms]">
                        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="rounded-full bg-sinyal px-6 py-3 font-semibold text-putih shadow-[0_8px_20px_rgb(31_91_216/0.3)] hover:bg-sinyal-tua">Masuk ke dashboard</a>
                        <a href="#kondisi-lini" class="font-semibold text-tinta underline decoration-baja underline-offset-4 hover:decoration-tinta">Lihat kondisi lini</a>
                    </div>
                    <ul aria-label="Yang dipantau" class="mt-10 flex max-w-[30rem] animate-muncul flex-wrap gap-2 [animation-delay:240ms]">
                        @foreach ($modul as $m)
                            <li class="rounded-full border border-garis px-3.5 py-1.5 text-kecil text-tinta-2">{{ $m }}</li>
                        @endforeach
                    </ul>
                </div>

                <div class="relative lg:col-span-7" data-hero-simulasi>
                    <div class="relative pb-[var(--bawah)] [--bawah:3rem] lg:[--bawah:10rem]">
                        <div aria-hidden="true" class="panel-garis absolute inset-x-0 bottom-0 animate-muncul rounded-[2rem_6rem_2rem_6rem] sm:rounded-[2.5rem_8rem_2.5rem_8rem]" style="top: calc((100% - var(--bawah)) * 0.19)"></div>
                        <div class="relative px-1 sm:px-4">
                            <figure class="relative m-0" aria-label="Gambar mesin press" data-figur-mesin>
                                @include('partials.mesin-press', ['kode' => 'PRS-01', 'counter' => '—', 'lampu' => 'hijau', 'jalan' => true, 'interaktif' => true])

                                {{-- Titik inspeksi --}}
                                <div class="pointer-events-none absolute inset-0">
                                    @foreach ($titikInspeksi as $i => $t)
                                        @php $kiri = $t['x'] / 600 > 0.5; @endphp
                                        <div class="absolute z-10 data-[dipilih]:z-20" style="left: {{ $t['x'] / 600 * 100 }}%; top: {{ $t['y'] / 520 * 100 }}%" data-titik="{{ $t['id'] }}">
                                            <button type="button" aria-expanded="false" aria-label="Titik {{ $t['no'] }}, {{ $t['nama'] }}" data-titik-tombol data-nama="{{ $t['nama'] }}" data-no="{{ $t['no'] }}"
                                                class="angka pointer-events-auto invisible relative flex size-8 -translate-x-1/2 -translate-y-1/2 scale-40 cursor-pointer items-center justify-center rounded-full bg-putih text-kecil font-bold text-tinta opacity-0 shadow-[0_2px_10px_rgb(19_37_68/0.25)] transition-[opacity,scale] duration-300 hover:bg-sinyal-muda aria-expanded:bg-sinyal aria-expanded:text-putih aria-expanded:ring-4 aria-expanded:ring-sinyal/25 data-[tampil]:visible data-[tampil]:scale-100 data-[tampil]:opacity-100 sm:size-9"
                                                style="transition-delay: {{ $i * 80 }}ms">
                                                {{ $t['no'] }}
                                                <span aria-hidden="true" hidden class="absolute -right-0.5 -top-0.5 size-2.5 rounded-full bg-andon-merah ring-2 ring-putih" data-titik-peringatan></span>
                                            </button>
                                            <div role="status" hidden data-titik-kartu
                                                class="pointer-events-auto absolute top-0 w-[13.5rem] -translate-y-5 animate-toast rounded-2xl bg-putih p-4 text-left shadow-[0_12px_32px_rgb(19_37_68/0.22)] sm:w-60 {{ $kiri ? 'right-6 sm:right-7' : 'left-6 sm:left-7' }}">
                                                <div class="flex items-start justify-between gap-2">
                                                    <p class="text-kecil text-tinta-2">Titik {{ $t['no'] }}, {{ mb_strtolower($t['nama']) }}</p>
                                                    <button type="button" data-titik-tutup aria-label="Tutup keterangan" class="-m-1 cursor-pointer rounded-full p-1 text-tinta-2 hover:bg-abu hover:text-tinta">
                                                        <x-ikon name="x" class="size-3.5" />
                                                    </button>
                                                </div>
                                                <p class="angka mt-1 flex items-center gap-2 text-h3 font-bold leading-none">
                                                    <span class="inline-block h-2.5 w-3.5 shrink-0 rounded-[2px]" aria-hidden="true" data-titik-lampu></span>
                                                    <span data-titik-nilai></span>
                                                </p>
                                                <p class="mt-2 text-kecil text-tinta-2" data-titik-catatan></p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </figure>
                        </div>
                    </div>

                    {{-- Kartu kendali simulasi --}}
                    <div class="relative z-30 mx-3 -mt-8 rounded-kartu bg-putih p-5 shadow-[0_18px_48px_rgb(19_37_68/0.18)] ring-1 ring-garis sm:mx-10 lg:absolute lg:-bottom-6 lg:left-[-2.5rem] lg:mx-0 lg:mt-0 lg:w-[21rem]" data-kartu-kendali>
                        <div role="radiogroup" aria-label="Pilih mesin" class="relative grid grid-cols-2 rounded-full bg-abu p-1">
                            @foreach ([1 => 'Press A', 2 => 'Press B'] as $id => $label)
                                <button type="button" role="radio" aria-checked="{{ $id === 1 ? 'true' : 'false' }}" data-pilih-mesin="{{ $id }}"
                                    class="relative flex cursor-pointer items-center justify-center gap-2 rounded-full px-3 py-1.5 text-kecil font-semibold text-tinta transition-colors aria-checked:bg-tinta aria-checked:text-putih">
                                    <span class="inline-block h-2.5 w-3.5 shrink-0 rounded-[2px] bg-andon-hijau" aria-hidden="true" data-lampu-pilihan></span>
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                        <div class="mt-4 flex items-end justify-between gap-3">
                            <div>
                                <p class="text-kecil text-tinta-2">OEE shift ini</p>
                                <p class="angka text-[2rem] font-extrabold leading-none font-stretch-semi-expanded" data-oee-nilai>—</p>
                            </div>
                            <button type="button" data-alih-mesin class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-tinta px-4 py-2 text-kecil font-semibold text-tinta hover:bg-tinta hover:text-putih data-[berhenti]:border-sinyal data-[berhenti]:bg-sinyal data-[berhenti]:text-putih data-[berhenti]:hover:bg-sinyal-tua">
                                <x-ikon name="pause" class="size-3.5" data-ikon-jeda />
                                <x-ikon name="play" class="hidden size-3.5" data-ikon-main />
                                <span data-label-alih>Hentikan mesin</span>
                            </button>
                        </div>
                        <p class="mt-2 flex flex-wrap items-center gap-x-2 text-kecil" aria-live="polite">
                            <span class="inline-block h-2.5 w-3.5 shrink-0 rounded-[2px] bg-baja" aria-hidden="true" data-oee-lampu></span>
                            <span class="text-tinta-2" data-oee-kelas></span>
                            <span class="font-semibold" data-status-mesin></span>
                        </p>
                        <dl class="mt-4 grid grid-cols-3 gap-3">
                            @foreach (['availability' => 'Availability', 'performance' => 'Performance', 'quality' => 'Quality'] as $kunci => $label)
                                <div class="min-w-0">
                                    <dt class="truncate text-[0.7rem] text-tinta-2">{{ $label }}</dt>
                                    <dd class="angka m-0 text-kecil font-semibold" data-komponen-nilai="{{ $kunci }}">—</dd>
                                    <div class="mt-1 h-1 overflow-hidden rounded-full bg-abu">
                                        <div class="h-full rounded-full bg-andon-hijau transition-[width] duration-300" style="width: 0%" data-komponen-batang="{{ $kunci }}"></div>
                                    </div>
                                </div>
                            @endforeach
                        </dl>
                        <div class="mt-4 flex items-center justify-between gap-3 border-t border-garis pt-3 text-[0.75rem] text-tinta-2">
                            <span>Simulasi, 1 detik = 1 menit shift.</span>
                            <button type="button" data-ulang-simulasi class="inline-flex shrink-0 cursor-pointer items-center gap-1 font-medium hover:text-tinta">
                                <x-ikon name="rotate-ccw" class="size-3" />
                                Ulangi
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Band OEE --}}
            <section aria-label="Tentang OEE" class="mx-auto max-w-[1320px] px-4 sm:px-8">
                <div class="relative overflow-hidden rounded-[2.5rem] bg-abu px-6 py-14 text-center sm:rounded-full sm:px-16 sm:py-16">
                    <span aria-hidden="true" class="pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 select-none text-[18rem] font-black leading-none text-garis/70">×</span>
                    <p class="relative mx-auto max-w-[38ch] text-lead font-medium italic text-tinta sm:text-h3">
                        Mesin yang jalan belum tentu produktif. OEE menunjukkan berapa bagian dari waktu shift yang benar-benar menghasilkan produk bagus.
                    </p>
                    <p class="relative mt-7 flex flex-wrap items-center justify-center gap-2 text-kecil font-semibold">
                        @foreach (['Availability', 'Performance', 'Quality'] as $k)
                            <span class="flex items-center gap-2">
                                <span class="rounded-full bg-putih px-3.5 py-1.5 ring-1 ring-garis">{{ $k }}</span>
                                <span aria-hidden="true" class="text-tinta-2">{{ $loop->last ? '=' : '×' }}</span>
                            </span>
                        @endforeach
                        <span class="rounded-full bg-tinta px-3.5 py-1.5 text-putih">OEE</span>
                    </p>
                </div>
            </section>

            {{-- Cuplikan dashboard --}}
            <section id="cuplikan" aria-labelledby="judul-cuplikan" class="mx-auto max-w-[1240px] scroll-mt-24 px-4 pt-24 sm:px-8 lg:pt-28">
                <h2 id="judul-cuplikan" class="text-h2 font-extrabold font-stretch-semi-expanded">Cuplikan dashboard</h2>
                <p class="mt-2 max-w-prose text-tinta-2">Output per jam dibandingkan dengan target, persis seperti di halaman Beranda.</p>

                <div class="mt-8 overflow-hidden rounded-[2rem] bg-panel p-2 sm:p-3">
                    <div class="rounded-[1.6rem] bg-putih p-5 sm:p-8">
                        @if (! $perJam)
                            <p class="py-10 text-tinta-2">Belum ada output tercatat hari ini. Data muncul setelah operator mencatat jam pertama.</p>
                        @else
                            <div class="grid gap-8 lg:grid-cols-12">
                                <div class="lg:col-span-4">
                                    <p class="text-kecil text-tinta-2">{{ Format::tanggalPanjang() }}, {{ $namaMesin }}</p>
                                    <p class="angka mt-4 text-[2.6rem] font-extrabold leading-none font-stretch-semi-expanded">{{ Format::angka($total) }}</p>
                                    <p class="mt-1 text-tinta-2">pcs dari target {{ Format::angka($targetTotal) }} pcs</p>
                                    <dl class="mt-8 divide-y divide-garis border-y border-garis text-kecil">
                                        <div class="flex justify-between gap-4 py-3">
                                            <dt class="text-tinta-2">Selisih dari target</dt>
                                            <dd class="angka m-0 font-semibold">{{ Format::angka($total - $targetTotal) }} pcs</dd>
                                        </div>
                                        <div class="flex justify-between gap-4 py-3">
                                            <dt class="text-tinta-2">Jam yang capai target</dt>
                                            <dd class="angka m-0 font-semibold">{{ $tercapai }} dari {{ count($perJam) }}</dd>
                                        </div>
                                        <div class="flex justify-between gap-4 py-3">
                                            <dt class="text-tinta-2">Jam terendah</dt>
                                            <dd class="angka m-0 font-semibold">{{ str_replace(':', '.', $terendah['jam']) }}, {{ $terendah['aktual'] }} pcs</dd>
                                        </div>
                                    </dl>
                                    <a href="{{ route('landing.contoh') }}" data-unduh data-toast-judul="Rekap diunduh" data-toast-isi="Berisi produksi per jam, downtime, dan OEE per mesin dari data contoh."
                                        class="mt-6 inline-flex items-center gap-2 rounded-full bg-sinyal px-5 py-2.5 text-kecil font-semibold text-putih hover:bg-sinyal-tua">
                                        <x-ikon name="download" class="size-4" />
                                        Unduh contoh rekap (.xlsx)
                                    </a>
                                </div>

                                <div class="min-w-0 lg:col-span-8" data-tampilan-cuplikan>
                                    <div class="flex items-center justify-between gap-4">
                                        <h3 class="font-semibold">Output per jam</h3>
                                        <div role="tablist" aria-label="Tampilan data" class="flex rounded-full bg-abu p-1 text-kecil font-semibold">
                                            @foreach (['grafik', 'tabel'] as $t)
                                                <button type="button" role="tab" aria-selected="{{ $t === 'grafik' ? 'true' : 'false' }}" data-pilih-tampilan="{{ $t }}"
                                                    class="cursor-pointer rounded-full px-3.5 py-1 capitalize text-tinta-2 hover:text-tinta aria-selected:bg-putih aria-selected:text-tinta aria-selected:shadow-sm">{{ $t }}</button>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="mt-4 flex h-72 gap-2 sm:h-80" role="img" aria-label="Grafik batang output per jam. Total {{ $total }} pcs dari target {{ $targetTotal }} pcs." data-tampilan="grafik">
                                        <div class="angka flex w-8 shrink-0 flex-col justify-between pb-6 text-right text-[12px] text-tinta-2" aria-hidden="true">
                                            @foreach (range(3, 0) as $i)
                                                <span class="leading-none">{{ Format::angka($i * $langkah) }}</span>
                                            @endforeach
                                        </div>
                                        <div class="flex min-w-0 flex-1 flex-col">
                                            <div class="relative flex-1 border-b border-badan-2">
                                                @foreach (range(0, 2) as $g)
                                                    <span class="absolute inset-x-0 border-t border-garis" style="top: {{ $g / 3 * 100 }}%" aria-hidden="true"></span>
                                                @endforeach
                                                <div class="absolute inset-0 flex items-end">
                                                    @foreach ($perJam as $d)
                                                        @php $selisih = $d['aktual'] - $d['target']; @endphp
                                                        <div class="group relative flex h-full flex-1 items-end justify-center px-[14%] hover:bg-abu">
                                                            <div class="w-full max-w-11 rounded-t-[4px] bg-sinyal" style="height: {{ min(100, $d['aktual'] / $atas * 100) }}%"></div>
                                                            <div class="angka pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 hidden w-max -translate-x-1/2 rounded-xl bg-tinta px-3.5 py-2.5 text-kecil text-putih shadow-lg group-hover:block">
                                                                <p class="font-semibold">Pukul {{ str_replace(':', '.', $d['jam']) }}</p>
                                                                <p class="mt-1 flex items-center gap-2"><span class="size-2.5 rounded-[3px] bg-sinyal" aria-hidden="true"></span>Aktual {{ $d['aktual'] }} pcs</p>
                                                                <p class="text-putih/75">Target {{ $d['target'] }} pcs, {{ $selisih >= 0 ? 'lebih '.$selisih : 'kurang '.(-$selisih) }}</p>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <div class="pointer-events-none absolute inset-x-0 border-t-2 border-dashed border-tinta" style="bottom: {{ $targetJam / $atas * 100 }}%" aria-hidden="true">
                                                    <span class="absolute -top-6 right-0 text-[12px] text-tinta">Target {{ Format::angka($targetJam) }} pcs/jam</span>
                                                </div>
                                            </div>
                                            <div class="angka flex h-6 items-end text-[12px] text-tinta-2" aria-hidden="true">
                                                @foreach ($perJam as $d)
                                                    <span class="flex-1 text-center">{{ $d['jam'] }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    <table class="mt-4 w-full text-left text-kecil" hidden data-tampilan="tabel">
                                        <thead>
                                            <tr class="border-b border-garis text-tinta-2">
                                                <th scope="col" class="py-2 font-medium">Jam</th>
                                                <th scope="col" class="py-2 text-right font-medium">Aktual</th>
                                                <th scope="col" class="py-2 text-right font-medium">Target</th>
                                                <th scope="col" class="py-2 text-right font-medium">Selisih</th>
                                            </tr>
                                        </thead>
                                        <tbody class="angka divide-y divide-garis">
                                            @foreach ($perJam as $d)
                                                @php $selisih = $d['aktual'] - $d['target']; @endphp
                                                <tr>
                                                    <td class="py-2.5">{{ str_replace(':', '.', $d['jam']) }}</td>
                                                    <td class="py-2.5 text-right font-semibold">{{ $d['aktual'] }}</td>
                                                    <td class="py-2.5 text-right">{{ $d['target'] }}</td>
                                                    <td class="py-2.5 text-right">{{ $selisih > 0 ? '+'.$selisih : $selisih }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- Untuk siapa --}}
            <section id="untuk-siapa" aria-labelledby="judul-peran" class="mx-auto grid max-w-[1240px] scroll-mt-24 items-center gap-12 px-4 pt-24 sm:px-8 lg:grid-cols-2 lg:gap-16 lg:pt-32" data-tab-peran>
                <div class="relative">
                    <svg aria-hidden="true" viewBox="0 0 16 28" class="pointer-events-none absolute -left-10 -top-16 h-80 w-auto opacity-60 sm:-left-20" fill="none" stroke-width="0.25">
                        <rect x="1" y="0.5" width="14" height="7" rx="1.5" class="stroke-garis" />
                        <rect x="1" y="8.5" width="14" height="7" rx="1.5" class="stroke-garis" />
                        <rect x="1" y="16.5" width="14" height="7" rx="1.5" class="stroke-garis" />
                        <rect x="7" y="23.5" width="2" height="4" class="stroke-garis" />
                    </svg>
                    <div class="relative">
                        <h2 id="judul-peran" class="max-w-[18ch] text-h2 font-extrabold text-balance font-stretch-semi-expanded">Satu sistem untuk lantai produksi dan ruang manajer</h2>
                        <p class="mt-4 max-w-[46ch] text-tinta-2">Operator mengisi data dari mesin. Manajer membaca hasilnya. Keduanya melihat angka yang sama, jadi tidak ada lagi rekap ganda di akhir shift.</p>
                        <div role="tablist" aria-label="Peran" class="mt-8 inline-flex rounded-full bg-abu p-1">
                            @foreach ($peran as $id => $p)
                                <button type="button" id="tab-{{ $id }}" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" aria-controls="panel-peran-{{ $id }}" tabindex="{{ $loop->first ? 0 : -1 }}" data-tab-tombol="{{ $id }}"
                                    class="relative cursor-pointer rounded-full px-5 py-2 font-semibold text-tinta-2 transition-colors hover:text-tinta aria-selected:bg-tinta aria-selected:text-putih">{{ $p['label'] }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="panel-garis relative min-h-[22rem] overflow-hidden rounded-[2rem_5rem_2rem_2rem] p-7 text-putih sm:p-10">
                    @foreach ($peran as $id => $p)
                        <div id="panel-peran-{{ $id }}" role="tabpanel" aria-labelledby="tab-{{ $id }}" class="animate-muncul" data-tab-panel="{{ $id }}" @unless ($loop->first) hidden @endunless>
                            <h3 class="text-h3 font-bold">{{ $p['judul'] }}</h3>
                            <p class="mt-2 max-w-[42ch] text-putih/75">{{ $p['ringkas'] }}</p>
                            <ul class="mt-7 space-y-3">
                                @foreach ($p['tugas'] as $tugas)
                                    <li class="flex items-start gap-3 rounded-2xl bg-white/[0.06] px-4 py-3">
                                        <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-sinyal">
                                            <x-ikon name="check" class="size-3" stroke-width="3" />
                                        </span>
                                        {{ $tugas }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Kondisi lini --}}
            <section id="kondisi-lini" aria-labelledby="judul-lini" class="mx-auto max-w-[1240px] scroll-mt-24 px-4 pt-24 sm:px-8 lg:pt-32" data-segar-landing="15">
                <div id="segar-lini" data-segar>
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h2 id="judul-lini" class="text-h2 font-extrabold font-stretch-semi-expanded">Kondisi mesin saat ini</h2>
                            <p class="mt-2 text-tinta-2">{{ auth()->check() ? 'Data asli lini Anda' : 'Data contoh' }}, diperbarui otomatis setiap 15 detik.</p>
                        </div>
                        <p class="angka text-kecil text-tinta-2">Diperbarui pukul {{ now()->format('H.i.s') }}</p>
                    </div>

                    @if (! $lini)
                        <p class="mt-8 rounded-kartu bg-abu p-6 text-tinta-2">Belum ada mesin terdaftar. Tambahkan mesin dari dashboard.</p>
                    @else
                        <ul class="tanpa-scrollbar -mx-4 mt-8 flex snap-x snap-mandatory scroll-px-4 gap-5 overflow-x-auto px-4 pb-2 sm:-mx-8 sm:scroll-px-8 sm:px-8" data-karosel>
                            @foreach ($lini as $m)
                                @php
                                    $ikon = match (strtoupper(substr($m['kode'], 0, 3))) { 'WLD' => 'flame', 'PNT' => 'paint-bucket', default => 'hammer' };
                                    $kelas = $m['oee'] !== null ? Format::klasifikasiOee($m['oee']) : null;
                                @endphp
                                <li @class(['flex w-[85%] shrink-0 snap-start flex-col rounded-kartu p-6 sm:w-[22rem]', 'bg-andon-merah/[0.07] ring-1 ring-andon-merah/25' => $m['downtime'], 'bg-abu' => ! $m['downtime']])>
                                    <div class="flex items-center justify-between gap-3 text-kecil text-tinta-2">
                                        <span>{{ $m['nama'] }}</span>
                                        <span class="angka">{{ $m['kode'] }}</span>
                                    </div>
                                    <div class="mt-4"><x-badge-status :status="$m['status']" /></div>
                                    <p class="mt-3 min-h-12 text-tinta">
                                        @if ($m['downtime'])
                                            {{ $m['downtime']['alasan'] }} sejak pukul {{ $m['downtime']['mulai'] }}.
                                        @elseif ($m['status'] === MachineStatus::Maintenance)
                                            Sedang perawatan terjadwal.
                                        @else
                                            Tidak ada downtime aktif.
                                        @endif
                                    </p>
                                    <p class="angka mb-6 mt-4 flex items-center gap-2 text-kecil">
                                        @if ($kelas)
                                            <x-lampu :tingkat="$kelas['tingkat']" />
                                            <span class="font-semibold">OEE {{ Format::persen($m['oee']) }}</span>
                                            <span class="text-tinta-2">{{ mb_strtolower($kelas['label']) }}</span>
                                        @else
                                            <span class="text-tinta-2">OEE belum dihitung</span>
                                        @endif
                                    </p>
                                    <div class="mt-auto flex items-center gap-3 border-t border-garis pt-4">
                                        <span class="flex size-10 items-center justify-center rounded-full bg-tinta text-putih"><x-ikon :name="$ikon" class="size-4.5" /></span>
                                        <div>
                                            <p class="font-semibold">{{ $m['nama'] }}</p>
                                            <p class="text-kecil text-tinta-2">Kapasitas {{ $m['kapasitas'] ?? '—' }} pcs/jam</p>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                @if ($lini)
                    <div class="mt-8 flex items-center justify-center gap-4">
                        <button type="button" aria-label="Mesin sebelumnya" data-geser="-1" class="flex size-10 cursor-pointer items-center justify-center rounded-full border border-garis text-tinta hover:border-tinta disabled:cursor-not-allowed disabled:opacity-35 disabled:hover:border-garis">
                            <x-ikon name="chevron-left" class="size-4" />
                        </button>
                        <div class="h-0.5 w-28 overflow-hidden rounded-full bg-garis" aria-hidden="true">
                            <div class="h-full origin-left scale-x-0 bg-tinta" data-progres-karosel></div>
                        </div>
                        <button type="button" aria-label="Mesin berikutnya" data-geser="1" class="flex size-10 cursor-pointer items-center justify-center rounded-full border border-garis text-tinta hover:border-tinta disabled:cursor-not-allowed disabled:opacity-35 disabled:hover:border-garis">
                            <x-ikon name="chevron-right" class="size-4" />
                        </button>
                    </div>
                @endif
            </section>

            {{-- Catat downtime (contoh) --}}
            <section id="catat-downtime" aria-labelledby="judul-catat" class="mx-auto max-w-[1240px] scroll-mt-24 px-4 py-24 sm:px-8 lg:py-32">
                <h2 id="judul-catat" class="text-h2 font-extrabold font-stretch-semi-expanded">Catat mesin berhenti</h2>
                <p class="mt-2 max-w-prose text-tinta-2">Begini operator mencatat downtime dari tablet. Coba isi formnya.</p>
                <div class="mt-8 grid gap-6 lg:grid-cols-12 lg:gap-10">
                    <aside class="relative overflow-hidden rounded-kartu bg-abu p-7 lg:col-span-5">
                        <ul class="relative space-y-6">
                            @foreach ([['clock', 'Shift berjalan', 'Shift 1, pukul 07.00 sampai 15.00.'], ['octagon-alert', 'Sedang berhenti', 'Mesin Press B sejak pukul 10.15 karena motor overheat.'], ['undo-2', 'Setelah mesin jalan lagi', 'Tutup catatan downtime dari halaman Mesin supaya durasinya dihitung ke OEE.']] as [$ikon, $judul, $isi])
                                <li class="flex gap-4">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-putih text-tinta ring-1 ring-garis"><x-ikon :name="$ikon" class="size-4.5" /></span>
                                    <div>
                                        <p class="font-semibold">{{ $judul }}</p>
                                        <p class="mt-0.5 text-kecil text-tinta-2">{{ $isi }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <svg aria-hidden="true" viewBox="0 0 16 28" class="pointer-events-none absolute -bottom-10 -right-6 h-56 w-auto" fill="none" stroke-width="0.25">
                            @foreach ([0.5, 8.5, 16.5] as $y)
                                <rect x="1" y="{{ $y }}" width="14" height="7" rx="1.5" class="stroke-garis" />
                            @endforeach
                        </svg>
                    </aside>

                    <form novalidate class="grid gap-5 sm:grid-cols-2 lg:col-span-7" data-form-contoh-downtime>
                        <label class="block text-kecil font-medium">
                            Mesin
                            <select name="mesin" class="kolom" aria-describedby="salah-mesin">
                                <option value="">Pilih mesin</option>
                                @foreach ($lini as $m)
                                    <option value="{{ $m['id'] }}" data-nama="{{ $m['nama'] }}">{{ $m['kode'] }}, {{ $m['nama'] }}</option>
                                @endforeach
                            </select>
                            <span id="salah-mesin" hidden class="mt-1.5 block text-andon-merah" data-salah="mesin">Pilih mesin yang berhenti.</span>
                        </label>
                        <label class="block text-kecil font-medium">
                            Kategori
                            <select name="kategori" class="kolom">
                                @foreach (['rusak' => 'Rusak', 'setup' => 'Setup atau ganti dies', 'material' => 'Menunggu material', 'istirahat' => 'Istirahat', 'lainnya' => 'Lainnya'] as $nilai => $label)
                                    <option value="{{ $nilai }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-kecil font-medium sm:col-span-2">
                            Mulai berhenti
                            <input type="time" name="mulai" value="{{ now()->format('H:i') }}" class="kolom angka sm:max-w-48">
                        </label>
                        <label class="block text-kecil font-medium sm:col-span-2">
                            Alasan
                            <textarea name="alasan" rows="4" placeholder="Misalnya: sensor tekanan hidrolik error" class="kolom resize-y" aria-describedby="salah-alasan"></textarea>
                            <span id="salah-alasan" hidden class="mt-1.5 block text-andon-merah" data-salah="alasan">Tulis alasan singkat, misalnya "Motor overheat".</span>
                        </label>
                        <div class="sm:col-span-2">
                            <button type="submit" class="cursor-pointer rounded-full bg-sinyal px-6 py-3 font-semibold text-putih shadow-[0_8px_20px_rgb(31_91_216/0.25)] hover:bg-sinyal-tua">Catat downtime</button>
                        </div>
                    </form>
                </div>
            </section>
        </main>

        <footer class="bg-panel text-putih">
            <div class="mx-auto flex max-w-[1240px] flex-col items-center px-4 pb-10 pt-16 text-center sm:px-8">
                <x-logo class="h-12 w-7 text-putih" />
                <p class="mt-4 text-lead font-extrabold font-stretch-expanded">Monitoring Produksi</p>
                <p class="mt-1 text-kecil text-putih/60">Status mesin, output, downtime, dan OEE dalam satu layar.</p>
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="mt-8 rounded-full bg-putih px-6 py-3 font-semibold text-tinta hover:bg-sinyal-muda">Masuk ke dashboard</a>
                <nav aria-label="Bagian halaman" class="mt-10">
                    <ul class="flex flex-wrap justify-center gap-x-8 gap-y-3 text-kecil text-putih/80">
                        @foreach ($menuBagian as $id => $label)
                            <li><a href="#{{ $id }}" class="hover:text-putih">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>
                <p class="mt-12 text-[0.75rem] text-putih/50">© {{ now()->year }} Monitoring Produksi. Versi awal dengan data contoh.</p>
            </div>
        </footer>
    </div>
</x-layouts.dasar>
