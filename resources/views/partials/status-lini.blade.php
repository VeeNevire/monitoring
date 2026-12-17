@use('App\Enums\MachineStatus')
@if ($shellMesin->isNotEmpty())
    <div class="d-none d-md-flex align-items-center gap-3 small border rounded px-2 py-1" aria-label="Status mesin">
        @foreach ([
            ['hijau', $shellMesin->where('status', MachineStatus::Running)->count(), 'jalan'],
            ['merah', $shellMesin->where('status', MachineStatus::Downtime)->count(), 'berhenti'],
            ['kuning', $shellMesin->whereIn('status', [MachineStatus::Maintenance, MachineStatus::Idle])->count(), 'idle/maint'],
        ] as [$warna, $jumlah, $label])
            <span class="d-flex align-items-center gap-1">
                <x-lampu :tingkat="$warna" />
                <strong>{{ $jumlah }}</strong>
                <span class="text-muted">{{ $label }}</span>
            </span>
        @endforeach
    </div>
@endif
