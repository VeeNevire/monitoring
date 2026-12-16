@php
    $toasts = [];
    if (session('toast')) {
        $toasts[] = session('toast');
    }
    // Kesalahan bisnis (bukan kesalahan kolom form) ditampilkan sebagai toast.
    if (isset($errors) && $errors->has('aksi')) {
        $toasts[] = ['type' => 'error', 'title' => 'Aksi gagal', 'description' => $errors->first('aksi')];
    }
@endphp
<div id="wadah-toast" aria-live="polite" class="pointer-events-none fixed bottom-4 right-4 z-[60] flex w-[min(22rem,calc(100vw-2rem))] flex-col gap-2"></div>
<script type="application/json" id="data-toast">@json($toasts)</script>
