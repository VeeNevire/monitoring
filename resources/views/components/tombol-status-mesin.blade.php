@props(['mesin', 'ringkas' => false])
@use('App\Enums\MachineStatus')
<div class="dropdown d-inline-block">
    <button type="button" class="btn btn-outline-secondary dropdown-toggle {{ $ringkas ? 'btn-sm' : '' }}" data-bs-toggle="dropdown" aria-expanded="false">
        Ubah Status
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        @foreach ([MachineStatus::Running, MachineStatus::Idle, MachineStatus::Maintenance, MachineStatus::Downtime] as $pilihan)
            <li>
                <form method="POST" action="{{ route('mesin.status', $mesin) }}" data-kirim-sekali>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $pilihan->value }}">
                    <button type="submit" class="dropdown-item {{ $pilihan === $mesin->status ? 'active' : '' }}" @disabled($pilihan === $mesin->status)>
                        <x-lampu :tingkat="$pilihan->andon()" class="me-1" />
                        {{ $pilihan->value }}
                        <small class="d-block text-muted">{{ $pilihan->description() }}</small>
                    </button>
                </form>
            </li>
        @endforeach
    </ul>
</div>
