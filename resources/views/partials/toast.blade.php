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
<div id="wadah-toast" class="toast-container position-fixed bottom-0 end-0 p-3" aria-live="polite"></div>
<script type="application/json" id="data-toast">@json($toasts)</script>
