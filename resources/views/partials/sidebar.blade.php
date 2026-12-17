@use('App\Enums\MachineStatus')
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
@endphp
<div class="d-flex flex-column p-3">
    <a href="{{ route('landing') }}" class="d-flex align-items-center gap-2 mb-3 text-white text-decoration-none">
        <x-logo class="h-7 w-4" />
        <span class="fs-5 fw-semibold">Monitoring Produksi</span>
    </a>
    <hr class="border-secondary my-2">

    <ul class="nav nav-pills flex-column mb-3">
        @foreach ($menuUtama as $item)
            @continue(! in_array($peran, $item['roles'], true))
            @php
                $dipilih = $menuAktif === $item['key'];
                $lencana = match ($item['key']) {
                    'mesin' => $jumlahBerhenti,
                    'produksi' => $shellPendingCount,
                    default => 0,
                };
            @endphp
            <li class="nav-item">
                @if ($item['key'] === 'master')
                    <a class="nav-link d-flex align-items-center gap-2 {{ $dipilih ? 'active' : '' }}" data-bs-toggle="collapse" href="#submenu-master" role="button" aria-expanded="{{ $dipilih ? 'true' : 'false' }}" aria-controls="submenu-master">
                        <x-ikon :name="$item['ikon']" />
                        {{ $item['label'] }}
                        <x-ikon name="chevron-down" class="ikon ms-auto" />
                    </a>
                    <div class="collapse {{ $dipilih ? 'show' : '' }}" id="submenu-master">
                        <ul class="nav flex-column ms-4">
                            @foreach ($masterAnak as $anak)
                                <li class="nav-item">
                                    <a href="{{ route('master.index', ['tab' => $anak['tab']]) }}" class="nav-link py-1 small {{ $tabMasterAktif === $anak['tab'] ? 'active' : '' }}" @if ($tabMasterAktif === $anak['tab']) aria-current="page" @endif>{{ $anak['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <a href="{{ route($item['route']) }}" class="nav-link d-flex align-items-center gap-2 {{ $dipilih ? 'active' : '' }}" @if ($dipilih) aria-current="page" @endif>
                        <x-ikon :name="$item['ikon']" />
                        {{ $item['label'] }}
                        @if ($lencana > 0)
                            <span class="badge rounded-pill ms-auto {{ $item['key'] === 'mesin' ? 'text-bg-danger' : 'text-bg-primary' }}">{{ $lencana }}</span>
                        @endif
                    </a>
                @endif
            </li>
        @endforeach
    </ul>

    @if ($shellMesin->isNotEmpty())
        <div class="small text-white-50 mb-1">Status mesin</div>
        <ul class="list-unstyled small mb-3">
            @foreach ($shellMesin as $m)
                <li>
                    <a href="{{ route('mesin.index', ['mesin' => $m->id]) }}" class="d-flex align-items-center gap-2 py-1 text-white text-decoration-none">
                        <x-lampu :tingkat="$m->status->andon()" />
                        <span class="fw-semibold">{{ $m->code }}</span>
                        <span class="text-white-50">{{ $m->status->label() }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    <hr class="border-secondary my-2">
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-outline-light btn-sm w-100">
            <x-ikon name="log-out" /> Keluar
        </button>
    </form>
</div>
