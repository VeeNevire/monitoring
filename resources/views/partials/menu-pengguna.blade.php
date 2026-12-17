<div class="dropdown">
    <button type="button" class="btn btn-light border dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
        <x-ikon name="user" />
        <span class="d-none d-sm-inline">{{ $pengguna->full_name }}</span>
    </button>
    <div class="dropdown-menu dropdown-menu-end">
        <div class="px-3 py-1">
            <div class="fw-semibold">{{ $pengguna->full_name }}</div>
            <small class="text-muted d-block">{{ $pengguna->email ?: '@'.$pengguna->username }}</small>
            <span class="badge text-bg-secondary mt-1">{{ $pengguna->role->label() }}</span>
        </div>
        <div class="dropdown-divider"></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="dropdown-item text-danger">
                <x-ikon name="log-out" /> Keluar
            </button>
        </form>
    </div>
</div>
