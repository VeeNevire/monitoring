/**
 * Script halaman aplikasi: memakai komponen Bootstrap (modal, dropdown, collapse, offcanvas, toast)
 * ditambah pembaruan otomatis, form, tab laporan, dan halaman masuk.
 * Event memakai delegasi pada document karena bagian [data-segar] diganti utuh saat diperbarui.
 */
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

/* ------------------------------------------------------------------ Toast */

const WARNA_TOAST = {
    success: 'text-bg-success',
    error: 'text-bg-danger',
    warning: 'text-bg-warning',
    info: 'text-bg-primary',
};

export function tampilkanToast({ type = 'success', title, description = null }) {
    const wadah = document.getElementById('wadah-toast');
    if (!wadah || !title) {
        return;
    }
    const toast = document.createElement('div');
    toast.className = `toast align-items-center border-0 ${WARNA_TOAST[type] ?? WARNA_TOAST.info}`;
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
    toast.setAttribute('aria-atomic', 'true');

    const baris = document.createElement('div');
    baris.className = 'd-flex';
    const isi = document.createElement('div');
    isi.className = 'toast-body';
    const judul = document.createElement('strong');
    judul.textContent = title;
    isi.append(judul);
    if (description) {
        const keterangan = document.createElement('div');
        keterangan.className = 'small';
        keterangan.textContent = description;
        isi.append(keterangan);
    }
    const tutup = document.createElement('button');
    tutup.type = 'button';
    tutup.className = `btn-close ${type === 'warning' ? '' : 'btn-close-white'} me-2 m-auto`;
    tutup.setAttribute('data-bs-dismiss', 'toast');
    tutup.setAttribute('aria-label', 'Tutup');
    baris.append(isi, tutup);
    toast.append(baris);
    wadah.append(toast);

    toast.addEventListener('hidden.bs.toast', () => toast.remove());
    bootstrap.Toast.getOrCreateInstance(toast, { delay: type === 'error' ? 7000 : 4500 }).show();
}

function toastAwal() {
    const data = document.getElementById('data-toast');
    if (!data) {
        return;
    }
    try {
        JSON.parse(data.textContent || '[]').forEach(tampilkanToast);
    } catch {
        /* data toast rusak: abaikan */
    }
}

/** Toast yang cukup muncul sekali per hari per judul, misalnya "Target hari ini tercapai". */
function toastSekali(akar = document) {
    akar.querySelectorAll('[data-toast-sekali]').forEach((el) => {
        const kunci = `mp_toast_${new Date().toISOString().slice(0, 10)}_${el.dataset.judul}`;
        try {
            if (localStorage.getItem(kunci)) {
                return;
            }
            localStorage.setItem(kunci, '1');
        } catch {
            return;
        }
        tampilkanToast({ type: 'success', title: el.dataset.judul, description: el.dataset.isi || null });
    });
}

/* ------------------------------------------------------------------ Modal */

function bukaModal(modal) {
    if (modal) {
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
}

/** Mengisi modal bersama (selesaikan downtime, tambah/edit mesin, audit stok, pasang jig) sesuai tombol pemicunya. */
function siapkanModal(modal, pemicu) {
    const formSelesai = modal.querySelector('[data-form-selesai-downtime]');
    if (formSelesai && pemicu.dataset.aksi) {
        formSelesai.action = pemicu.dataset.aksi;
        formSelesai.querySelector('[data-isi-id]').value = pemicu.dataset.id ?? '';
        const isian = formSelesai.querySelector('textarea[data-isi-awal]');
        if (isian) {
            isian.value = isian.dataset.isiAwal;
        }
        const deskripsi = modal.querySelector('[data-modal-deskripsi]');
        if (deskripsi && pemicu.dataset.mesin) {
            deskripsi.textContent = `${pemicu.dataset.mesin} akan ditandai kembali berjalan (RUNNING).`;
        }
        bersihkanKesalahan(formSelesai);
    }

    const formMesin = modal.querySelector('[data-form-mesin]');
    if (formMesin && pemicu.dataset.mode) {
        const edit = pemicu.dataset.mode === 'edit';
        const isi = edit ? JSON.parse(pemicu.dataset.isi || '{}') : { code: '', name: '', capacity_per_hour: 100, status: 'IDLE' };
        formMesin.action = edit ? pemicu.dataset.aksi : formMesin.dataset.aksiTambah;
        formMesin.querySelector('[data-metode]').disabled = !edit;
        formMesin.querySelector('[data-nama-form]').value = edit ? 'mesin-edit' : 'mesin-tambah';
        formMesin.querySelector('[data-isi-id]').value = edit ? pemicu.dataset.id : '';
        Object.entries(isi).forEach(([nama, nilai]) => {
            const kolom = formMesin.elements.namedItem(nama);
            if (kolom) {
                kolom.value = nilai ?? '';
            }
        });
        const judul = document.getElementById(`${modal.id}-judul`);
        if (judul) {
            judul.textContent = edit ? 'Edit Mesin' : 'Tambah Mesin Baru';
        }
        const label = formMesin.querySelector('[data-label-kirim]');
        if (label) {
            label.textContent = edit ? label.dataset.labelEdit : label.dataset.labelTambah;
        }
        bersihkanKesalahan(formMesin);
    }

    if (pemicu.dataset.stokId) {
        const selectStok = modal.querySelector('#j-stok');
        if (selectStok instanceof HTMLSelectElement) {
            selectStok.value = pemicu.dataset.stokId;
        }
    }

    if (pemicu.dataset.auditAction) {
        const form = modal.querySelector('[data-audit-form]');
        if (form instanceof HTMLFormElement) {
            form.action = pemicu.dataset.auditAction;
        }
        const batchLabel = modal.querySelector('[data-audit-batch-label]');
        if (batchLabel) {
            batchLabel.textContent = pemicu.dataset.auditBatch || '-';
        }
        const isian = { '#a-tgl': 'auditDate', '#a-qty': 'auditQty', '#a-notes': 'auditNotes', '#a-audit': 'auditCatatan' };
        Object.entries(isian).forEach(([pemilih, kunci]) => {
            const kolom = modal.querySelector(pemilih);
            if (kolom instanceof HTMLInputElement) {
                kolom.value = pemicu.dataset[kunci] || '';
            }
        });
    }
}

/** Menghapus tanda kesalahan validasi lama saat modal dibuka untuk data lain. */
function bersihkanKesalahan(form) {
    form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    form.querySelectorAll('[data-pesan-salah]').forEach((el) => el.remove());
}

/* ------------------------------------------------------ Pembaruan otomatis */

let sedangMemperbarui = false;

function bolehDiperbarui() {
    if (document.hidden || sedangMemperbarui) {
        return false;
    }
    if (document.querySelector('.modal.show, .dropdown-menu.show, .offcanvas.show, .offcanvas.showing')) {
        return false;
    }
    const aktif = document.activeElement;
    if (aktif && aktif.closest('[data-segar]') && aktif.matches('input, select, textarea')) {
        return false;
    }
    // Jangan menimpa form yang sedang diisi di dalam bagian yang diperbarui.
    return !document.querySelector('[data-segar] form[data-kotor]');
}

/**
 * Mengambil ulang halaman ini dan mengganti setiap [data-segar] berdasarkan id-nya.
 *
 * @returns {Promise<boolean>}
 */
export async function perbaruiHalaman({ paksa = false } = {}) {
    if (!paksa && !bolehDiperbarui()) {
        return false;
    }
    sedangMemperbarui = true;
    try {
        const respons = await fetch(window.location.href, {
            headers: { Accept: 'text/html', 'X-Pembaruan-Otomatis': '1' },
            credentials: 'same-origin',
            cache: 'no-store',
        });
        const tujuan = new URL(respons.url);
        if (respons.redirected && tujuan.pathname !== window.location.pathname) {
            // Sesi berakhir atau peran berubah: ikuti pengalihan server.
            window.location.href = respons.url;
            return false;
        }
        if (!respons.ok) {
            return false;
        }
        const dokumen = new DOMParser().parseFromString(await respons.text(), 'text/html');
        document.querySelectorAll('[data-segar][id]').forEach((lama) => {
            const baru = dokumen.getElementById(lama.id);
            if (baru) {
                lama.replaceWith(document.importNode(baru, true));
            }
        });
        document.querySelectorAll('[data-segar]').forEach((bagian) => toastSekali(bagian));
        document.dispatchEvent(new CustomEvent('halaman:diperbarui'));
        return true;
    } catch {
        return false;
    } finally {
        sedangMemperbarui = false;
    }
}

function mulaiPembaruanOtomatis() {
    const pemicu = document.querySelector('[data-segar-interval], [data-segar-landing]');
    const detik = Number(pemicu?.dataset.segarInterval ?? pemicu?.dataset.segarLanding ?? 0);
    if (detik > 0) {
        setInterval(() => perbaruiHalaman(), detik * 1000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                perbaruiHalaman();
            }
        });
    }
}

async function segarkanSekarang(tombol) {
    tombol.disabled = true;
    const berhasil = await perbaruiHalaman({ paksa: true });
    tombol.disabled = false;
    if (berhasil) {
        tampilkanToast({ type: 'success', title: 'Data diperbarui' });
    } else {
        tampilkanToast({ type: 'error', title: 'Gagal memuat ulang', description: 'Periksa koneksi lalu coba lagi.' });
    }
}

/* --------------------------------------------------------------- Formulir */

function tandaiSibuk(form, pengirim) {
    const tombol = pengirim ?? form.querySelector('[type="submit"]');
    if (!tombol) {
        return;
    }
    // Ditunda agar nilai tombol (bila ada) tetap ikut terkirim.
    setTimeout(() => {
        tombol.disabled = true;
        const labelSibuk = tombol.dataset.labelSibuk;
        if (!labelSibuk) {
            return;
        }
        const label = tombol.querySelector('[data-label-kirim]');
        if (label) {
            label.textContent = labelSibuk;
            return;
        }
        tombol.textContent = labelSibuk;
    }, 0);
}

function jamSekarang() {
    const d = new Date();
    return `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
}

/** Kolom jam [data-isi-jam-sekarang] mengikuti jam berjalan sampai pengguna mengubahnya. */
function perbaruiJamSekarang() {
    document.querySelectorAll('input[data-isi-jam-sekarang]:not([data-diubah])').forEach((el) => {
        if (document.activeElement !== el) {
            el.value = jamSekarang();
        }
    });
}

/** Total target harian = masuk Open x jig per Open x isi per jig. */
function hitungTarget(form) {
    const nilai = [...form.querySelectorAll('[data-faktor-target]')].map((el) => parseInt(el.value, 10) || 0);
    const total = form.querySelector('[data-total-target]');
    if (total && nilai.every((n) => n > 0)) {
        total.value = nilai.reduce((a, b) => a * b, 1);
    }
}

/* ----------------------------------------------------------- Tab laporan */

function pilihTab(tombol) {
    const daftar = tombol.closest('[data-tabs]');
    const nilai = tombol.dataset.tab;
    daftar.querySelectorAll('[data-tab]').forEach((t) => {
        const dipilih = t === tombol;
        t.classList.toggle('active', dipilih);
        t.setAttribute('aria-selected', dipilih ? 'true' : 'false');
        t.tabIndex = dipilih ? 0 : -1;
    });
    document.querySelectorAll('[data-panel]').forEach((p) => {
        p.hidden = p.dataset.panel !== nilai;
    });
    document.querySelectorAll('[data-input-tab]').forEach((input) => {
        input.value = nilai;
    });
    const url = new URL(window.location.href);
    url.searchParams.set('tab', nilai);
    history.replaceState(null, '', url);
}

/* ------------------------------------------------------------ Halaman masuk */

function pilihAkunDemo(tombol) {
    const form = tombol.closest('main')?.querySelector('form');
    if (!form) {
        return;
    }
    form.querySelector('[data-input-username]').value = tombol.dataset.username;
    form.querySelector('[data-input-sandi]').value = tombol.dataset.password;
    tombol.closest('[data-akun-demo]').querySelectorAll('[data-username]').forEach((b) => {
        const dipilih = b === tombol;
        b.setAttribute('aria-pressed', dipilih ? 'true' : 'false');
        b.classList.toggle('btn-primary', dipilih);
        b.classList.toggle('btn-outline-primary', !dipilih);
    });
}

function alihSandi(tombol) {
    const input = tombol.parentElement.querySelector('input');
    const tampil = input.type === 'password';
    input.type = tampil ? 'text' : 'password';
    tombol.textContent = tampil ? 'Sembunyi' : 'Lihat';
    tombol.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
}

/* ------------------------------------------------------------ Delegasi */

document.addEventListener('click', (e) => {
    const target = e.target instanceof Element ? e.target : null;
    if (!target) {
        return;
    }

    const pembukaModal = target.closest('[data-buka-modal]');
    if (pembukaModal) {
        const modal = document.getElementById(pembukaModal.dataset.bukaModal);
        if (modal) {
            siapkanModal(modal, pembukaModal);
            bukaModal(modal);
        }
        return;
    }

    const segarkan = target.closest('[data-segarkan-sekarang]');
    if (segarkan) {
        segarkanSekarang(segarkan);
        return;
    }

    const tab = target.closest('[data-tabs] [data-tab]');
    if (tab) {
        e.preventDefault();
        pilihTab(tab);
        return;
    }

    const unduh = target.closest('a[data-unduh]');
    if (unduh && unduh.dataset.toastJudul) {
        tampilkanToast({ type: 'success', title: unduh.dataset.toastJudul, description: unduh.dataset.toastIsi || null });
    }

    const akunDemo = target.closest('[data-akun-demo] [data-username]');
    if (akunDemo) {
        pilihAkunDemo(akunDemo);
        return;
    }
    const lihatSandi = target.closest('[data-lihat-sandi]');
    if (lihatSandi) {
        alihSandi(lihatSandi);
    }
});

document.addEventListener('keydown', (e) => {
    // Panah kiri/kanan berpindah tab laporan.
    const tab = e.target instanceof Element ? e.target.closest('[data-tabs] [data-tab]') : null;
    if (tab && (e.key === 'ArrowRight' || e.key === 'ArrowLeft')) {
        const semua = [...tab.closest('[data-tabs]').querySelectorAll('[data-tab]')];
        const i = semua.indexOf(tab);
        const berikut = semua[(i + (e.key === 'ArrowRight' ? 1 : semua.length - 1)) % semua.length];
        pilihTab(berikut);
        berikut.focus();
    }
});

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }
    if (form.dataset.konfirmasi && !window.confirm(form.dataset.konfirmasi)) {
        e.preventDefault();
        return;
    }
    if (e.defaultPrevented) {
        return;
    }
    delete form.dataset.kotor;
    if (form.hasAttribute('data-kirim-sekali')) {
        tandaiSibuk(form, e.submitter);
    }
});

document.addEventListener('input', (e) => {
    const el = e.target;
    if (!(el instanceof Element)) {
        return;
    }
    const form = el.closest('form');
    if (form && form.method.toLowerCase() === 'post') {
        form.dataset.kotor = '1';
    }
    if (el.matches('[data-isi-jam-sekarang]')) {
        el.dataset.diubah = '1';
    }
    if (el.matches('[data-faktor-target]')) {
        hitungTarget(el.closest('form'));
    }
});

document.addEventListener('change', (e) => {
    const el = e.target;
    if (!(el instanceof Element)) {
        return;
    }
    const form = el.closest('form[data-kirim-otomatis]');
    if (form && el.matches('select, input[type="date"], input[type="month"]')) {
        form.requestSubmit();
    }
});

/* Form di modal yang ditutup tidak lagi dianggap sedang diisi. */
document.addEventListener('hidden.bs.modal', (e) => {
    if (e.target instanceof Element) {
        e.target.querySelectorAll('form[data-kotor]').forEach((f) => delete f.dataset.kotor);
    }
});

/* -------------------------------------------------------------- Mulai */

function mulai() {
    toastAwal();
    toastSekali();
    document.querySelectorAll('.modal[data-buka-awal]').forEach(bukaModal);
    mulaiPembaruanOtomatis();
    setInterval(perbaruiJamSekarang, 30000);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mulai);
} else {
    mulai();
}
