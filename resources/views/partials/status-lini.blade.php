{{-- Ringkasan status mesin di bar atas: jumlah mesin per warna andon. --}}
@use('App\Enums\MachineStatus')
@if ($shellMesin->isNotEmpty())
    <p class="angka hidden h-10 items-center gap-4 rounded-xl border border-garis bg-putih px-3.5 text-[12px] md:flex" aria-label="Status mesin">
        @foreach ([
            ['hijau', $shellMesin->where('status', MachineStatus::Running)->count(), 'jalan'],
            ['merah', $shellMesin->where('status', MachineStatus::Downtime)->count(), 'berhenti'],
            ['kuning', $shellMesin->whereIn('status', [MachineStatus::Maintenance, MachineStatus::Idle])->count(), 'idle/maint'],
        ] as [$warna, $jumlah, $label])
            <span class="flex items-center gap-1.5">
                <x-lampu :tingkat="$warna" />
                <span class="font-semibold">{{ $jumlah }}</span>
                <span class="text-tinta-2">{{ $label }}</span>
            </span>
        @endforeach
    </p>
@endif
