{{-- Pemberitahuan sistem, produksi pending, dan kondisi mesin. --}}
@use('App\Enums\NotificationType')
@php
    $totalNotif = $shellNotifikasi->count() + $shellAlertMesin->count() + ($shellPending ? 1 : 0);
    $kunciLokal = [...$shellAlertMesin->pluck('kunci')->all(), ...($shellPending ? [$shellPending['kunci']] : [])];
@endphp
<div class="dropdown">
    <button type="button" class="btn btn-light border position-relative" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Pemberitahuan, {{ $totalNotif }} butir">
        <x-ikon name="bell" />
        @if ($totalNotif > 0)
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $totalNotif > 99 ? '99+' : $totalNotif }}</span>
        @endif
    </button>
    <div class="dropdown-menu dropdown-menu-end p-0" style="width: 320px; max-width: calc(100vw - 2rem)">
        <div class="d-flex align-items-center justify-content-between border-bottom px-3 py-2">
            <strong class="small">Pemberitahuan</strong>
            @if ($totalNotif > 0)
                <form method="POST" action="{{ route('notifikasi.read-all') }}">
                    @csrf
                    @foreach ($kunciLokal as $kunci)
                        <input type="hidden" name="kunci[]" value="{{ $kunci }}">
                    @endforeach
                    <button type="submit" class="btn btn-link btn-sm p-0">Tandai semua dibaca</button>
                </form>
            @endif
        </div>

        <div class="list-group list-group-flush" style="max-height: 320px; overflow-y: auto">
            @if ($totalNotif === 0)
                <div class="list-group-item text-center text-muted small py-3">Tidak ada pemberitahuan baru.</div>
            @endif

            @if ($shellPending)
                <div class="list-group-item d-flex gap-2">
                    <span class="lampu bg-primary mt-1"></span>
                    <a href="{{ route('produksi.index') }}" class="flex-grow-1 text-decoration-none text-body small">
                        <div class="fw-semibold">{{ $shellPending['jumlah'] }} catatan produksi PENDING</div>
                        <div class="text-muted">Menunggu verifikasi Supervisor / Admin.</div>
                    </a>
                    <form method="POST" action="{{ route('notifikasi.dismiss') }}">
                        @csrf
                        <input type="hidden" name="kunci" value="{{ $shellPending['kunci'] }}">
                        <button type="submit" class="btn-close btn-sm" aria-label="Tandai telah dibaca"></button>
                    </form>
                </div>
            @endif

            @foreach ($shellNotifikasi as $n)
                <div class="list-group-item d-flex gap-2">
                    <span @class([
                        'lampu mt-1',
                        'bg-danger' => $n->type === NotificationType::Alert,
                        'bg-warning' => $n->type === NotificationType::Warning,
                        'bg-success' => $n->type === NotificationType::TargetAchieved,
                        'bg-primary' => $n->type === NotificationType::Info,
                    ])></span>
                    <div class="flex-grow-1 small">
                        <div class="fw-semibold">{{ $n->title }}</div>
                        <div class="text-muted">{{ $n->message }}</div>
                        <div class="text-muted">{{ $n->created_at->format('d/m H.i') }}</div>
                    </div>
                    <form method="POST" action="{{ route('notifikasi.read', $n) }}">
                        @csrf
                        <button type="submit" class="btn-close btn-sm" aria-label="Tandai sudah dibaca"></button>
                    </form>
                </div>
            @endforeach

            @foreach ($shellAlertMesin as $b)
                <div class="list-group-item d-flex gap-2">
                    <span class="lampu mt-1 {{ $b['warna'] }}"></span>
                    <a href="{{ route('mesin.index', ['mesin' => $b['mesin_id']]) }}" class="flex-grow-1 text-decoration-none text-body small">
                        <div class="fw-semibold">{{ $b['judul'] }}</div>
                        <div class="text-muted">{{ $b['isi'] }}</div>
                    </a>
                    <form method="POST" action="{{ route('notifikasi.dismiss') }}">
                        @csrf
                        <input type="hidden" name="kunci" value="{{ $b['kunci'] }}">
                        <button type="submit" class="btn-close btn-sm" aria-label="Tandai telah dibaca"></button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>
