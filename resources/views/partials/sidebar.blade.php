{{-- Sidebar putih: ubin ikon, bilah sinyal biru di menu aktif, papan andon mini per mesin. --}}
@use('App\Enums\MachineStatus')
@use('App\Support\WorkdayClock')
@use('App\Support\Format')
@php
    $peran = auth()->user()->role->value;
    $tabMasterAktif = $menuAktif === 'master' ? request()->query('tab', 'mesin') : null;
    $masterAnak = array_values(array_filter([
        ['tab' => 'mesin', 'label' => 'Mesin'],
        ['tab' => 'produk', 'label' => 'Jenis Stay'],
        ['tab' => 'downtime', 'label' => 'Alasan Downtime'],
        $peran === 'ADMIN' ? ['tab' => 'users', 'label' => 'Pengguna'] : null,
    ]));
    $menuUtama = [
        ['key' => 'beranda', 'route' => 'dashboard', 'label' => 'Beranda', 'ikon' => 'layout-dashboard', 'roles' => ['ADMIN', 'SUPERVISOR', 'MANAGER', 'OPERATOR']],
        ['key' => 'master', 'route' => 'master.index', 'label' => 'Master Data', 'ikon' => 'database', 'roles' => ['ADMIN', 'SUPERVISOR']],
        ['key' => 'target', 'route' => 'target.index', 'label' => 'Target Produksi', 'ikon' => 'target', 'roles' => ['ADMIN', 'SUPERVISOR', 'MANAGER', 'OPERATOR']],
        ['key' => 'mesin', 'route' => 'mesin.index', 'label' => 'Mesin', 'ikon' => 'cog', 'roles' => ['ADMIN', 'SUPERVISOR', 'MANAGER', 'OPERATOR']],
        ['key' => 'produksi', 'route' => 'produksi.index', 'label' => 'Produksi', 'ikon' => 'package', 'roles' => ['ADMIN', 'SUPERVISOR', 'MANAGER', 'OPERATOR']],
        ['key' => 'laporan', 'route' => 'laporan.index', 'label' => 'Laporan', 'ikon' => 'file-text', 'roles' => ['ADMIN', 'SUPERVISOR', 'MANAGER']],
        ['key' => 'aktivitas', 'route' => 'aktivitas.index', 'label' => 'Log Aktivitas', 'ikon' => 'history', 'roles' => ['ADMIN', 'SUPERVISOR']],
    ];
    $jumlahBerhenti = $shellMesin->where('status', MachineStatus::Downtime)->count();
    $hariSidebar = WorkdayClock::progress();
@endphp
<div class="flex h-full min-h-0 flex-col">
    <div @class(['flex shrink-0 items-center', 'flex-col gap-3' => $ciut, 'gap-3 pl-1' => ! $ciut])>
        <a href="{{ route('landing') }}" aria-label="Monitoring Produksi, halaman awal" class="flex min-w-0 items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-tinta">
                <x-logo class="h-6 w-3.5 text-putih" />
            </span>
            @unless ($ciut)
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-[14px] font-extrabold font-stretch-semi-expanded">Monitoring</span>
                    <span class="block truncate text-[12px] text-tinta-2">Cat Stay Pabrik</span>
                </span>
            @endunless
        </a>
        @if ($bisaCiut)
            <button type="button" data-ciutkan aria-label="{{ $ciut ? 'Perluas menu' : 'Ciutkan menu' }}" aria-pressed="{{ $ciut ? 'true' : 'false' }}"
                @class(['flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-tinta-2 hover:bg-permukaan hover:text-tinta', 'ml-auto' => ! $ciut])>
                <x-ikon :name="$ciut ? 'panel-left-open' : 'panel-left-close'" class="size-4" />
            </button>
        @endif
    </div>

    <div class="tanpa-scrollbar mt-6 min-h-0 flex-1 overflow-y-auto overflow-x-hidden">
        <nav aria-label="Navigasi utama">
            <ul class="space-y-1.5">
                @foreach ($menuUtama as $item)
                    @continue(! in_array($peran, $item['roles'], true))
                    @php
                        $dipilih = $menuAktif === $item['key'];
                        $lencanaMesin = $item['key'] === 'mesin' ? $jumlahBerhenti : 0;
                        $lencanaProduksi = $item['key'] === 'produksi' ? $shellPendingCount : 0;
                        $lencana = $lencanaMesin ?: $lencanaProduksi;
                        $labelLencana = $lencanaMesin ? "{$lencanaMesin} mesin berhenti" : "{$lencanaProduksi} produksi menunggu verifikasi";
                    @endphp
                    <li class="relative">
                        @if ($item['key'] === 'master' && ! $ciut)
                            @php $masterTerbuka = $dipilih; @endphp
                            <button type="button" data-submenu-toggle="master" aria-expanded="{{ $masterTerbuka ? 'true' : 'false' }}"
                                @class([
                                    'group flex w-full cursor-pointer items-center gap-3 rounded-xl py-1.5 pl-1.5 pr-3 text-left text-[13.5px] transition-colors',
                                    'font-semibold text-tinta' => $dipilih,
                                    'text-tinta-2 hover:bg-permukaan hover:text-tinta' => ! $dipilih,
                                ])>
                                <span @class([
                                    'relative flex size-[34px] shrink-0 items-center justify-center rounded-[10px] transition-colors',
                                    'bg-sinyal text-putih shadow-[0_6px_14px_-6px_rgb(31_91_216/0.7)]' => $dipilih,
                                    'bg-permukaan text-tinta-2 group-hover:bg-putih group-hover:text-tinta' => ! $dipilih,
                                ])>
                                    <x-ikon :name="$item['ikon']" class="size-[17px]" />
                                </span>
                                <span class="truncate">{{ $item['label'] }}</span>
                                <x-ikon name="chevron-down" data-submenu-chevron @class(['ml-auto size-4 shrink-0 text-tinta-2 transition-transform duration-200', 'rotate-180' => $masterTerbuka]) />
                            </button>
                            <ul data-submenu="master" @if (! $masterTerbuka) hidden @endif class="mt-1 space-y-0.5 pl-11 pr-2">
                                @foreach ($masterAnak as $anak)
                                    @php $anakDipilih = $tabMasterAktif === $anak['tab']; @endphp
                                    <li>
                                        <a href="{{ route('master.index', ['tab' => $anak['tab']]) }}" @if ($anakDipilih) aria-current="page" @endif
                                            @class([
                                                'flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-[12.5px] transition-colors',
                                                'bg-sinyal/10 font-semibold text-sinyal' => $anakDipilih,
                                                'text-tinta-2 hover:bg-permukaan hover:text-tinta' => ! $anakDipilih,
                                            ])>
                                            <span @class(['size-1.5 rounded-full', 'bg-sinyal' => $anakDipilih, 'bg-tinta-2/40' => ! $anakDipilih]) aria-hidden="true"></span>
                                            <span class="truncate">{{ $anak['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <a href="{{ route($item['route']) }}" @if ($dipilih) aria-current="page" @endif
                                @if ($ciut) title="{{ $item['label'] }}" aria-label="{{ $lencana ? $item['label'].', '.$labelLencana : $item['label'] }}" @endif
                                @class([
                                    'group flex items-center gap-3 rounded-xl py-1.5 text-[13.5px] transition-colors',
                                    'justify-center' => $ciut,
                                    'pl-1.5 pr-3' => ! $ciut,
                                    'font-semibold text-tinta' => $dipilih,
                                    'text-tinta-2 hover:bg-permukaan hover:text-tinta' => ! $dipilih,
                                ])>
                                <span @class([
                                    'relative flex size-[34px] shrink-0 items-center justify-center rounded-[10px] transition-colors',
                                    'bg-sinyal text-putih shadow-[0_6px_14px_-6px_rgb(31_91_216/0.7)]' => $dipilih,
                                    'bg-permukaan text-tinta-2 group-hover:bg-putih group-hover:text-tinta' => ! $dipilih,
                                ])>
                                    <x-ikon :name="$item['ikon']" class="size-[17px]" />
                                    @if ($ciut && $lencana > 0)
                                        <span @class(['absolute -right-1 -top-1 size-2.5 rounded-full ring-2 ring-putih', 'bg-andon-merah' => $lencanaMesin, 'bg-sinyal' => ! $lencanaMesin])></span>
                                    @endif
                                </span>
                                @unless ($ciut)
                                    <span class="truncate">{{ $item['label'] }}</span>
                                    @if ($lencana > 0)
                                        <span title="{{ $labelLencana }}" @class(['angka ml-auto flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold', 'bg-andon-merah/10 text-andon-merah' => $lencanaMesin, 'bg-sinyal/10 text-sinyal' => ! $lencanaMesin])>
                                            <span @class(['size-1.5 rounded-full', 'bg-andon-merah' => $lencanaMesin, 'bg-sinyal' => ! $lencanaMesin]) aria-hidden="true"></span>
                                            {{ $lencana }}
                                        </span>
                                    @endif
                                @endunless
                            </a>
                        @endif
                        @if ($dipilih)
                            <span aria-hidden="true" @class(['absolute top-[19px] h-6 w-1 -translate-y-1/2 rounded-full bg-sinyal', '-left-3' => $ciut, '-left-4' => ! $ciut])></span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        @if ($shellMesin->isNotEmpty())
            <div @class(['mt-6', 'flex flex-col items-center gap-2' => $ciut])>
                @unless ($ciut)
                    <p class="mb-2 px-1.5 text-[11.5px] font-medium text-tinta-2">Status mesin</p>
                @endunless
                <ul @class(['flex flex-col items-center gap-2.5' => $ciut, 'space-y-0.5' => ! $ciut])>
                    @foreach ($shellMesin as $m)
                        <li>
                            <a href="{{ route('mesin.index', ['mesin' => $m->id]) }}" title="{{ $m->name }}: {{ $m->status->label() }}"
                                @class(['flex items-center gap-2.5 rounded-lg text-[12.5px] hover:bg-permukaan', 'p-1.5' => $ciut, 'px-1.5 py-1.5' => ! $ciut])>
                                <x-lampu :tingkat="$m->status->andon()" @class(['animate-pulse motion-reduce:animate-none' => $m->status === MachineStatus::Downtime]) />
                                @if ($ciut)
                                    <span class="sr-only">{{ $m->name }}: {{ $m->status->label() }}</span>
                                @else
                                    <span class="angka w-16 shrink-0 truncate font-semibold">{{ $m->code }}</span>
                                    <span class="truncate text-tinta-2">{{ $m->status->label() }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="mt-auto shrink-0 space-y-2 border-t border-garis pt-4">
        @unless ($ciut)
            {{-- Kartu navy: garis waktu operasional harian. --}}
            <div class="panel-garis rounded-2xl p-4 text-putih">
                <div class="flex items-baseline justify-between gap-2">
                    <span class="text-[13px] font-semibold">{{ $hariSidebar['label'] }}</span>
                    <span class="angka text-[11px] text-putih/60">{{ $hariSidebar['jam'] }}</span>
                </div>
                <div class="relative mt-3 h-2 rounded-full bg-white/10" role="progressbar" aria-label="Progres operasional harian"
                    aria-valuenow="{{ round($hariSidebar['persen'] * 100) }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full bg-penunjuk transition-[width] duration-1000" style="width: {{ $hariSidebar['persen'] * 100 }}%"></div>
                    @foreach (range(1, 7) as $i)
                        <span aria-hidden="true" class="absolute top-0 h-2 w-px bg-panel/70" style="left: {{ $i / 8 * 100 }}%"></span>
                    @endforeach
                </div>
                <p class="angka mt-2.5 text-[11.5px] text-putih/70">Sisa {{ Format::durasi($hariSidebar['sisaMenit']) }}</p>
            </div>
        @endunless
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" @if ($ciut) title="Keluar" aria-label="Keluar" @endif
                @class(['flex w-full cursor-pointer items-center gap-3 rounded-xl py-2 text-[13px] text-tinta-2 transition-colors hover:bg-andon-merah/5 hover:text-andon-merah', 'justify-center' => $ciut, 'px-3' => ! $ciut])>
                <x-ikon name="log-out" class="size-[17px]" />
                @unless ($ciut) Keluar @endunless
            </button>
        </form>
    </div>
</div>
