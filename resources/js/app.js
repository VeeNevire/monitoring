/**
 * Perilaku halaman aplikasi (tanpa framework): toast, modal, dropdown, pembaruan otomatis,
 * form, tab laporan, sidebar, dan laci menu. Semua memakai delegasi event pada document
 * karena bagian [data-segar] diganti utuh saat halaman diperbarui.
 */

const formatAngka = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
const formatPersen = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const kurangiGerak = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ------------------------------------------------------------------ Toast */

const GAYA_TOAST = {
    success: { ikon: 'text-andon-hijau', jalur: '<path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/>' },
    error: { ikon: 'text-andon-merah', jalur: '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>' },
    warning: { ikon: 'text-andon-kuning', jalur: '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>' },
    info: { ikon: 'text-sinyal', jalur: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>' },
};

export function tampilkanToast({ type = 'success', title, description = null }) {
    const wadah = document.getElementById('wadah-toast');
    if (!wadah || !title) {
        return;
    }
    const gaya = GAYA_TOAST[type] ?? GAYA_TOAST.info;
    const toast = document.createElement('div');
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
    toast.className = 'pointer-events-auto flex animate-toast items-start gap-3 rounded-2xl border border-garis bg-putih p-4 text-tinta shadow-[0_12px_32px_rgb(19_37_68/0.18)]';

    const ikon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    ikon.setAttribute('viewBox', '0 0 24 24');
    ikon.setAttribute('fill', 'none');
    ikon.setAttribute('stroke', 'currentColor');
    ikon.setAttribute('stroke-width', '2');
    ikon.setAttribute('stroke-linecap', 'round');
    ikon.setAttribute('stroke-linejoin', 'round');
    ikon.setAttribute('aria-hidden', 'true');
    ikon.setAttribute('class', `mt-0.5 size-4.5 shrink-0 ${gaya.ikon}`);
    ikon.innerHTML = gaya.jalur;

    const teks = document.createElement('div');
    teks.className = 'min-w-0 flex-1';
    const judul = document.createElement('p');
    judul.className = 'text-[14px] font-semibold';
    judul.textContent = title;
    teks.append(judul);
    if (description) {
        const isi = document.createElement('p');
        isi.className = 'mt-0.5 text-kecil text-tinta-2';
        isi.textContent = description;
        teks.append(isi);
    }

    const tutup = document.createElement('button');
    tutup.type = 'button';
    tutup.setAttribute('aria-label', 'Tutup pemberitahuan');
    tutup.className = '-m-1 cursor-pointer rounded-full p-1 text-tinta-2 hover:bg-abu hover:text-tinta';
    tutup.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-3.5" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
    tutup.addEventListener('click', () => toast.remove());

    toast.append(ikon, teks, tutup);
    wadah.append(toast);
    setTimeout(() => toast.remove(), type === 'error' ? 7000 : 4500);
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

/* ------------------------------------------------------------ Modal dialog */

function bukaModal(dialog, pemicu = null) {
    if (!dialog || dialog.open) {
        return;
    }
    siapkanModal(dialog, pemicu);
    dialog.showModal();
}

/** Mengisi modal bersama (selesaikan downtime, tambah/edit mesin) sesuai tombol pemicunya. */
function siapkanModal(dialog, pemicu) {
    if (!pemicu) {
        return;
    }

    const formSelesai = dialog.querySelector('[data-form-selesai-downtime]');
    if (formSelesai && pemicu.dataset.aksi) {
        formSelesai.action = pemicu.dataset.aksi;
        formSelesai.querySelector('[data-isi-id]').value = pemicu.dataset.id ?? '';
        const isian = formSelesai.querySelector('textarea[data-isi-awal]');
        if (isian) {
            isian.value = isian.dataset.isiAwal;
        }
        const deskripsi = dialog.querySelector('[data-modal-deskripsi]');
        if (deskripsi && pemicu.dataset.mesin) {
            deskripsi.textContent = `${pemicu.dataset.mesin} akan ditandai kembali berjalan (RUNNING).`;
        }
        bersihkanKesalahan(formSelesai);
    }

    const formMesin = dialog.querySelector('[data-form-mesin]');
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
        const judul = document.getElementById(`${dialog.id}-judul`);
        if (judul) {
            judul.textContent = edit ? 'Edit Mesin' : 'Tambah Mesin Baru';
        }
        const label = formMesin.querySelector('[data-label-kirim]');
        if (label) {
            label.textContent = edit ? label.dataset.labelEdit : label.dataset.labelTambah;
        }
        bersihkanKesalahan(formMesin);
    }
}

/** Menghapus tanda kesalahan validasi lama saat modal dibuka untuk data lain. */
function bersihkanKesalahan(form) {
    form.querySelectorAll('[aria-invalid="true"]').forEach((el) => el.removeAttribute('aria-invalid'));
    form.querySelectorAll('[data-pesan-salah]').forEach((el) => el.remove());
}

/* ---------------------------------------------------------------- Dropdown */

function tutupSemuaDropdown(kecuali = null) {
    document.querySelectorAll('[data-dropdown]').forEach((dd) => {
        if (dd === kecuali) {
            return;
        }
        const menu = dd.querySelector('[data-dropdown-menu]');
        if (menu && !menu.hidden) {
            menu.hidden = true;
            dd.querySelector('[data-dropdown-tombol]')?.setAttribute('aria-expanded', 'false');
        }
    });
}

function adaDropdownTerbuka() {
    return [...document.querySelectorAll('[data-dropdown-menu]')].some((m) => !m.hidden);
}

/* -------------------------------------------------------------- Laci menu */

function aturLaci(buka) {
    const laci = document.querySelector('[data-laci]');
    if (!laci) {
        return;
    }
    laci.hidden = !buka;
    document.querySelector('[data-buka-laci]')?.setAttribute('aria-expanded', buka ? 'true' : 'false');
    document.body.classList.toggle('overflow-hidden', buka);
}

/* ------------------------------------------------------ Pembaruan otomatis */

let sedangMemperbarui = false;

function bolehDiperbarui() {
    if (document.hidden || sedangMemperbarui) {
        return false;
    }
    if (document.querySelector('dialog[open]') || adaDropdownTerbuka()) {
        return false;
    }
    const laci = document.querySelector('[data-laci]');
    if (laci && !laci.hidden) {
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
    const ikon = tombol.querySelector('[data-ikon-putar]');
    ikon?.classList.add('animate-spin');
    const berhasil = await perbaruiHalaman({ paksa: true });
    ikon?.classList.remove('animate-spin');
    tombol.disabled = false;
    if (berhasil) {
        tampilkanToast({ type: 'success', title: 'Data diperbarui' });
    } else {
        tampilkanToast({ type: 'error', title: 'Gagal memuat ulang', description: 'Periksa koneksi lalu coba lagi.' });
    }
}

/* -------------------------------------------------------- Angka berjalan */

function angkaNaik(akar = document) {
    akar.querySelectorAll('[data-angka-naik]').forEach((el) => {
        const akhir = Number(el.dataset.angkaNaik) || 0;
        const persen = el.dataset.jenis === 'persen';
        const tulis = (nilai) => {
            el.textContent = persen ? `${formatPersen.format(nilai)}%` : formatAngka.format(nilai);
        };
        if (kurangiGerak() || akhir === 0) {
            tulis(akhir);
            return;
        }
        const durasi = 900;
        const mulai = performance.now();
        const langkah = (sekarang) => {
            const t = Math.min(1, (sekarang - mulai) / durasi);
            const mulus = 1 - (1 - t) ** 3;
            tulis(akhir * mulus);
            if (t < 1) {
                requestAnimationFrame(langkah);
            }
        };
        requestAnimationFrame(langkah);
    });
}

/* --------------------------------------------------------------- Formulir */

function hitungTotal(form) {
    const total = [...form.querySelectorAll('[data-jumlah]')].reduce((jumlah, el) => jumlah + (parseInt(el.value, 10) || 0), 0);
    const keluaran = form.querySelector('[data-total]');
    if (keluaran) {
        keluaran.textContent = formatAngka.format(total);
    }
}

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
        [...tombol.childNodes].filter((n) => n.nodeType === Node.TEXT_NODE).forEach((n) => n.remove());
        tombol.append(document.createTextNode(` ${labelSibuk}`));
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

/* ----------------------------------------------------------- Tab laporan */

function pilihTab(tombol) {
    const daftar = tombol.closest('[data-tabs]');
    const nilai = tombol.dataset.tab;
    daftar.querySelectorAll('[data-tab]').forEach((t) => {
        const dipilih = t === tombol;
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

/* ---------------------------------------------------------------- Sidebar */

async function alihSidebar() {
    const sidebar = document.querySelector('[data-sidebar]');
    const konten = document.querySelector('[data-konten]');
    if (!sidebar || !konten) {
        return;
    }
    const ciut = sidebar.dataset.ciut !== '1';
    sidebar.dataset.ciut = ciut ? '1' : '0';
    document.cookie = `mp_sidebar_ciut=${ciut ? '1' : '0'}; path=/; max-age=31536000; samesite=lax`;
    sidebar.classList.toggle('w-[76px]', ciut);
    sidebar.classList.toggle('px-3', ciut);
    sidebar.classList.toggle('w-64', !ciut);
    sidebar.classList.toggle('px-4', !ciut);
    konten.classList.toggle('lg:pl-[76px]', ciut);
    konten.classList.toggle('lg:pl-64', !ciut);
    // Isi sidebar (label, lencana) dirender server sesuai cookie.
    await perbaruiHalaman({ paksa: true });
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
        b.setAttribute('aria-pressed', b === tombol ? 'true' : 'false');
    });
}

function alihSandi(tombol) {
    const input = tombol.parentElement.querySelector('input');
    const tampil = input.type === 'password';
    input.type = tampil ? 'text' : 'password';
    tombol.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    tombol.querySelector('[data-ikon-lihat]')?.classList.toggle('hidden', tampil);
    tombol.querySelector('[data-ikon-sembunyi]')?.classList.toggle('hidden', !tampil);
}

/* ------------------------------------------------------------ Delegasi */

document.addEventListener('click', (e) => {
    const target = e.target instanceof Element ? e.target : null;
    if (!target) {
        return;
    }

    const pembukaModal = target.closest('[data-buka-modal]');
    if (pembukaModal) {
        tutupSemuaDropdown();
        const modal = document.getElementById(pembukaModal.dataset.bukaModal);
        if (modal && pembukaModal.dataset.stokId) {
            const selectStok = modal.querySelector('#j-stok');
            if (selectStok instanceof HTMLSelectElement) {
                selectStok.value = pembukaModal.dataset.stokId;
            }
        }
        if (modal && pembukaModal.dataset.auditAction) {
            const form = modal.querySelector('[data-audit-form]');
            if (form instanceof HTMLFormElement) {
                form.action = pembukaModal.dataset.auditAction;
            }
            const batchLabel = modal.querySelector('[data-audit-batch-label]');
            if (batchLabel) {
                batchLabel.textContent = pembukaModal.dataset.auditBatch || '—';
            }
            const tgl = modal.querySelector('#a-tgl');
            if (tgl instanceof HTMLInputElement) {
                tgl.value = pembukaModal.dataset.auditDate || '';
            }
            const qty = modal.querySelector('#a-qty');
            if (qty instanceof HTMLInputElement) {
                qty.value = pembukaModal.dataset.auditQty || '';
            }
            const notes = modal.querySelector('#a-notes');
            if (notes instanceof HTMLInputElement) {
                notes.value = pembukaModal.dataset.auditNotes || '';
            }
            const audit = modal.querySelector('#a-audit');
            if (audit instanceof HTMLInputElement) {
                audit.value = pembukaModal.dataset.auditCatatan || '';
            }
        }
        bukaModal(modal, pembukaModal);
        return;
    }
    const penutupModal = target.closest('[data-tutup-modal]');
    if (penutupModal) {
        penutupModal.closest('dialog')?.close();
        return;
    }
    // Klik pada latar dialog menutupnya.
    if (target instanceof HTMLDialogElement && target.open) {
        const kotak = target.getBoundingClientRect();
        const diLuar = e.clientX < kotak.left || e.clientX > kotak.right || e.clientY < kotak.top || e.clientY > kotak.bottom;
        if (diLuar) {
            target.close();
        }
        return;
    }

    const tombolDropdown = target.closest('[data-dropdown-tombol]');
    if (tombolDropdown) {
        const dd = tombolDropdown.closest('[data-dropdown]');
        const menu = dd.querySelector('[data-dropdown-menu]');
        tutupSemuaDropdown(dd);
        menu.hidden = !menu.hidden;
        tombolDropdown.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
        return;
    }
    if (!target.closest('[data-dropdown-menu]')) {
        tutupSemuaDropdown();
    }

    if (target.closest('[data-buka-laci]')) {
        aturLaci(true);
        return;
    }
    if (target.closest('[data-tutup-laci]')) {
        aturLaci(false);
        return;
    }
    // Pindah halaman dari laci: tutup lacinya.
    if (target.closest('[data-laci] a')) {
        aturLaci(false);
    }

    const ciutkan = target.closest('[data-ciutkan]');
    if (ciutkan) {
        alihSidebar();
        return;
    }

    const segarkan = target.closest('[data-segarkan-sekarang]');
    if (segarkan) {
        segarkanSekarang(segarkan);
        return;
    }

    const tab = target.closest('[data-tabs] [data-tab]');
    if (tab) {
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
    if (e.key === 'Escape') {
        if (adaDropdownTerbuka()) {
            const terbuka = [...document.querySelectorAll('[data-dropdown]')].find((dd) => !dd.querySelector('[data-dropdown-menu]')?.hidden);
            tutupSemuaDropdown();
            terbuka?.querySelector('[data-dropdown-tombol]')?.focus();
        }
        aturLaci(false);
    }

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
    const hitung = el.closest('[data-hitung-total]');
    if (hitung && el.matches('[data-jumlah]')) {
        hitungTotal(hitung);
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

/* Form yang ditutup lewat modal tidak lagi dianggap sedang diisi. */
document.addEventListener(
    'close',
    (e) => {
        if (e.target instanceof HTMLDialogElement) {
            e.target.querySelectorAll('form[data-kotor]').forEach((f) => delete f.dataset.kotor);
        }
    },
    true,
);

/* ---------------------------------------------------- Submenu Sidebar */

function aturSubmenu(kunci, buka) {
    document.querySelectorAll(`[data-submenu-toggle="${kunci}"]`).forEach((btn) => {
        btn.setAttribute('aria-expanded', buka ? 'true' : 'false');
        const chevron = btn.querySelector('[data-submenu-chevron]');
        if (chevron) {
            chevron.classList.toggle('rotate-180', buka);
        }
    });
    document.querySelectorAll(`[data-submenu="${kunci}"]`).forEach((panel) => {
        panel.hidden = !buka;
    });
}

document.addEventListener('click', (e) => {
    const toggle = e.target instanceof Element ? e.target.closest('[data-submenu-toggle]') : null;
    if (!toggle) {
        return;
    }
    const kunci = toggle.getAttribute('data-submenu-toggle');
    if (!kunci) {
        return;
    }
    const buka = toggle.getAttribute('aria-expanded') !== 'true';
    aturSubmenu(kunci, buka);
    try {
        localStorage.setItem(`pms_submenu_${kunci}`, buka ? '1' : '0');
    } catch {
        /* abaikan bila storage penuh */
    }
});

/* -------------------------------------------------------------- Mulai */

function mulai() {
    toastAwal();
    toastSekali();
    angkaNaik();
    document.querySelectorAll('[data-submenu-toggle]').forEach((btn) => {
        const kunci = btn.getAttribute('data-submenu-toggle');
        if (!kunci || btn.getAttribute('aria-expanded') === 'true') {
            return;
        }
        try {
            if (localStorage.getItem(`pms_submenu_${kunci}`) === '1') {
                aturSubmenu(kunci, true);
            }
        } catch {
            /* abaikan */
        }
    });
    document.querySelectorAll('[data-hitung-total]').forEach(hitungTotal);
    document.querySelectorAll('dialog[data-buka-awal]').forEach((d) => d.showModal());
    mulaiPembaruanOtomatis();
    setInterval(perbaruiJamSekarang, 30000);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mulai);
} else {
    mulai();
}
