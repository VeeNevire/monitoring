/**
 * Interaksi halaman awal: header, menu bagian, simulasi mesin press (1 tick = 1 menit shift),
 * titik inspeksi, tab peran, cuplikan grafik/tabel, karosel kondisi lini, dan form contoh downtime.
 */
import { tampilkanToast } from './app';

const DURASI_TICK_MS = 400;
const fmtAngka = new Intl.NumberFormat('id-ID');
const fmtPersen = new Intl.NumberFormat('id-ID', { style: 'percent', minimumFractionDigits: 1, maximumFractionDigits: 1 });
const angka = (n) => fmtAngka.format(Math.round(n ?? 0));
const persen = (n) => (n == null || Number.isNaN(n) ? '0,0%' : fmtPersen.format(n));
const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const LAMPU = { hijau: 'bg-andon-hijau', kuning: 'bg-andon-kuning', merah: 'bg-andon-merah' };

/* ---------------------------------------------------------------- Header */

function header() {
    const el = document.querySelector('[data-header-landing]');
    const tombol = document.querySelector('[data-menu-mobile-tombol]');
    const menu = document.getElementById('menu-mobile');
    if (!el) {
        return;
    }
    const aturGulir = () => el.toggleAttribute('data-tergulir', window.scrollY > 8 || (menu && !menu.hidden));
    window.addEventListener('scroll', aturGulir, { passive: true });
    aturGulir();

    const aturMenu = (buka) => {
        menu.hidden = !buka;
        tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        tombol.setAttribute('aria-label', buka ? 'Tutup menu' : 'Buka menu');
        tombol.querySelector('[data-ikon-buka]').classList.toggle('hidden', buka);
        tombol.querySelector('[data-ikon-tutup]').classList.toggle('hidden', !buka);
        aturGulir();
    };
    tombol?.addEventListener('click', () => aturMenu(menu.hidden));
    document.querySelectorAll('[data-tutup-menu-mobile]').forEach((a) => a.addEventListener('click', () => aturMenu(false)));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && menu && !menu.hidden) {
            aturMenu(false);
        }
    });

    // Tandai bagian yang sedang berada di tengah layar.
    const bagian = [...new Set([...document.querySelectorAll('[data-menu-bagian]')].map((a) => a.dataset.menuBagian))]
        .map((id) => document.getElementById(id))
        .filter(Boolean);
    const tandai = (id) => {
        document.querySelectorAll('[data-menu-bagian]').forEach((a) => {
            if (a.dataset.menuBagian === id) {
                a.setAttribute('aria-current', 'location');
            } else {
                a.removeAttribute('aria-current');
            }
        });
    };
    const pengamat = new IntersectionObserver(
        (entri) => {
            const terlihat = entri.filter((e) => e.isIntersecting);
            if (terlihat.length) {
                tandai(terlihat[0].target.id);
            } else if (window.scrollY < 200) {
                tandai(null);
            }
        },
        { rootMargin: '-45% 0px -50% 0px' },
    );
    bagian.forEach((b) => pengamat.observe(b));
}

/* ------------------------------------------------------- Simulasi shift */

const KARAKTER = {
    1: { performa: 0.9, rasioReject: 0.048 },
    2: { performa: 0.88, rasioReject: 0.058 },
};

const KOMPONEN = [
    { id: 'motor', batas: 95 },
    { id: 'hidrolik', batas: 160 },
    { id: 'dies', batas: 25000 },
    { id: 'counter', batas: null },
];

/** Snapshot menit ke-300 shift 1, sama dengan data contoh versi sebelumnya. */
const AWAL = [
    { id: 1, kode: 'PRS-01', nama: 'Mesin Press A', kapasitas: 100, jalan: true, menit: 300, downtime: 38, hasil: 393, reject: 19, suhu: 82, tekanan: 140, pukulan: 18240, berhentiSejak: null, alasan: null },
    { id: 2, kode: 'PRS-02', nama: 'Mesin Press B', kapasitas: 100, jalan: false, menit: 300, downtime: 90, hasil: 308, reject: 18, suhu: 103, tekanan: 22, pukulan: 22110, berhentiSejak: 275, alasan: 'Motor overheat' },
];

const mendekati = (nilai, target, laju) => nilai + (target - nilai) * laju;

function majukan(m) {
    const k = KARAKTER[m.id] ?? { performa: 0.9, rasioReject: 0.05 };
    const goyang = (Math.random() - 0.5) * 2;
    const berikut = { ...m, menit: m.menit + 1 };
    if (m.jalan) {
        const tambah = (m.kapasitas / 60) * k.performa;
        berikut.hasil = m.hasil + tambah;
        berikut.reject = m.reject + tambah * k.rasioReject;
        berikut.pukulan = m.pukulan + tambah;
        berikut.suhu = mendekati(m.suhu, 82, 0.06) + goyang * 0.3;
        berikut.tekanan = mendekati(m.tekanan, 140, 0.25) + goyang * 1.5;
    } else {
        berikut.downtime = m.downtime + 1;
        berikut.suhu = mendekati(m.suhu, 45, 0.015);
        berikut.tekanan = mendekati(m.tekanan, 22, 0.25);
    }
    return berikut;
}

function hitungOee(m) {
    const waktuJalan = Math.max(0, m.menit - m.downtime);
    const availability = m.menit > 0 ? waktuJalan / m.menit : 0;
    const outputIdeal = (waktuJalan / 60) * m.kapasitas;
    const performance = outputIdeal > 0 ? Math.min(1, m.hasil / outputIdeal) : 0;
    const quality = m.hasil > 0 ? (m.hasil - m.reject) / m.hasil : 0;
    return { availability, performance, quality, oee: availability * performance * quality };
}

function klasifikasiOee(nilai) {
    if (nilai >= 0.85) {
        return { tingkat: 'hijau', label: 'World Class (≥85%)' };
    }
    if (nilai >= 0.7) {
        return { tingkat: 'hijau', label: 'Baik / Good (≥70%)' };
    }
    if (nilai >= 0.5) {
        return { tingkat: 'kuning', label: 'Cukup / Acceptable (≥50%)' };
    }
    return { tingkat: 'merah', label: 'Rendah / Poor (<50%)' };
}

function nilaiKomponen(m, id) {
    return { motor: m.suhu, hidrolik: m.tekanan, dies: m.pukulan, counter: m.hasil }[id] ?? 0;
}

function tingkatKomponen(m, komponen) {
    if (!komponen.batas) {
        return null;
    }
    const nilai = nilaiKomponen(m, komponen.id);
    if (nilai > komponen.batas) {
        return 'merah';
    }
    if (nilai > komponen.batas * 0.9) {
        return 'kuning';
    }
    return 'hijau';
}

function formatNilai(m, id) {
    switch (id) {
        case 'motor':
            return `${Math.round(m.suhu)} °C`;
        case 'hidrolik':
            return `${Math.round(m.tekanan)} bar`;
        case 'dies':
            return angka(m.pukulan);
        case 'counter':
            return `${angka(m.hasil)} pcs`;
        default:
            return '';
    }
}

function catatanKomponen(m, id, tingkat) {
    switch (id) {
        case 'motor':
            if (tingkat === 'merah') {
                return 'Melebihi batas aman 95 °C. Periksa pendingin dan beban motor.';
            }
            return tingkat === 'kuning' ? 'Mendekati batas aman 95 °C.' : 'Dalam batas aman 95 °C.';
        case 'hidrolik':
            return m.jalan ? 'Tekanan kerja normal. Batas 160 bar.' : 'Tekanan siaga karena mesin berhenti.';
        case 'dies': {
            const sisa = angka(Math.max(0, 25000 - m.pukulan));
            return tingkat !== 'hijau' ? `Dies perlu segera diganti. Sisa ${sisa} pukulan.` : `Dies diganti setiap 25.000 pukulan. Sisa ${sisa} pukulan.`;
        }
        case 'counter':
            return `Reject ${angka(m.reject)} pcs. Target sampai menit ke-${m.menit}: ${angka((m.menit / 60) * m.kapasitas)} pcs.`;
        default:
            return '';
    }
}

function setLampu(el, tingkat) {
    if (!el) {
        return;
    }
    el.classList.remove('bg-andon-hijau', 'bg-andon-kuning', 'bg-andon-merah', 'bg-baja');
    el.classList.add(LAMPU[tingkat] ?? 'bg-baja');
}

function heroSimulasi() {
    const akar = document.querySelector('[data-hero-simulasi]');
    if (!akar) {
        return;
    }
    const svg = akar.querySelector('[data-mesin-press]');
    const figur = akar.querySelector('[data-figur-mesin]');
    const kartu = akar.querySelector('[data-kartu-kendali]');
    const titik = [...akar.querySelectorAll('[data-titik]')];

    let daftar = AWAL.map((m) => ({ ...m }));
    let idMesin = 1;
    let aktif = null;
    let titikTampil = false;

    const mesin = () => daftar.find((m) => m.id === idMesin);

    function gambarMesin(m) {
        const jalan = m.jalan;
        svg.querySelector('[data-ram]').classList.toggle('ram-jalan', jalan);
        svg.querySelector('[data-roda]').classList.toggle('roda-jalan', jalan);
        svg.querySelector('[data-kode]').textContent = m.kode;
        svg.querySelector('[data-counter]').textContent = angka(m.hasil);
        const lampu = jalan ? 'hijau' : 'merah';
        svg.querySelectorAll('[data-lampu]').forEach((r) => {
            const warna = r.dataset.lampu;
            r.classList.remove('fill-andon-merah', 'fill-andon-kuning', 'fill-andon-hijau', 'fill-badan');
            r.classList.add(warna === lampu ? `fill-andon-${warna}` : 'fill-badan');
        });
        const panas = tingkatKomponen(m, KOMPONEN[0]) === 'merah';
        const motor = svg.querySelector('[data-motor]');
        motor.classList.toggle('fill-[#f6d5cf]', panas);
        motor.classList.toggle('fill-badan', !panas);
        svg.querySelectorAll('[data-bagian]').forEach((g) => {
            const dipilih = g.dataset.bagian === aktif;
            g.classList.toggle('stroke-sinyal', dipilih);
            g.classList.toggle('stroke-tinta', !dipilih);
            g.setAttribute('stroke-width', dipilih ? '2.25' : '1.5');
        });
        svg.querySelectorAll('[data-garis-penunjuk]').forEach((g) => {
            g.querySelector('line').setAttribute('stroke-width', g.dataset.garisPenunjuk === aktif ? '2' : '1.25');
        });
        figur.setAttribute('aria-label', `Gambar ${m.nama}, ${jalan ? 'sedang jalan' : 'berhenti'}`);
    }

    function gambarTitik(m) {
        titik.forEach((wadah) => {
            const id = wadah.dataset.titik;
            const komponen = KOMPONEN.find((k) => k.id === id);
            const tombol = wadah.querySelector('[data-titik-tombol]');
            const kartuTitik = wadah.querySelector('[data-titik-kartu]');
            const dipilih = aktif === id;
            const tingkat = tingkatKomponen(m, komponen);
            const nilai = formatNilai(m, id);

            tombol.toggleAttribute('data-tampil', titikTampil);
            tombol.setAttribute('aria-expanded', dipilih ? 'true' : 'false');
            tombol.setAttribute('aria-label', `Titik ${tombol.dataset.no}, ${tombol.dataset.nama}: ${nilai}`);
            wadah.toggleAttribute('data-dipilih', dipilih);
            wadah.querySelector('[data-titik-peringatan]').hidden = !(tingkat === 'merah' && !dipilih);

            kartuTitik.hidden = !dipilih;
            if (dipilih) {
                const lampu = kartuTitik.querySelector('[data-titik-lampu]');
                lampu.hidden = !tingkat;
                setLampu(lampu, tingkat);
                kartuTitik.querySelector('[data-titik-nilai]').textContent = nilai;
                kartuTitik.querySelector('[data-titik-catatan]').textContent = catatanKomponen(m, id, tingkat);
            }
        });
    }

    function gambarKartu(m) {
        const hasil = hitungOee(m);
        const kelas = klasifikasiOee(hasil.oee);
        kartu.querySelectorAll('[data-pilih-mesin]').forEach((b) => {
            const data = daftar.find((x) => x.id === Number(b.dataset.pilihMesin));
            b.setAttribute('aria-checked', data.id === idMesin ? 'true' : 'false');
            setLampu(b.querySelector('[data-lampu-pilihan]'), data.jalan ? 'hijau' : 'merah');
        });
        kartu.querySelector('[data-oee-nilai]').textContent = persen(hasil.oee);
        setLampu(kartu.querySelector('[data-oee-lampu]'), kelas.tingkat);
        kartu.querySelector('[data-oee-kelas]').textContent = `${kelas.label}.`;
        const lama = m.jalan ? 0 : m.menit - m.berhentiSejak;
        kartu.querySelector('[data-status-mesin]').textContent = m.jalan ? 'Mesin jalan.' : `Berhenti ${lama} menit, ${m.alasan.toLowerCase()}.`;

        const alih = kartu.querySelector('[data-alih-mesin]');
        alih.toggleAttribute('data-berhenti', !m.jalan);
        alih.querySelector('[data-ikon-jeda]').classList.toggle('hidden', !m.jalan);
        alih.querySelector('[data-ikon-main]').classList.toggle('hidden', m.jalan);
        alih.querySelector('[data-label-alih]').textContent = m.jalan ? 'Hentikan mesin' : 'Jalankan lagi';

        ['availability', 'performance', 'quality'].forEach((kunci) => {
            kartu.querySelector(`[data-komponen-nilai="${kunci}"]`).textContent = persen(hasil[kunci]);
            const batang = kartu.querySelector(`[data-komponen-batang="${kunci}"]`);
            batang.style.width = `${Math.min(100, hasil[kunci] * 100)}%`;
            batang.classList.remove('bg-andon-hijau', 'bg-andon-kuning', 'bg-andon-merah');
            batang.classList.add(LAMPU[kelas.tingkat]);
        });
    }

    function gambar() {
        const m = mesin();
        gambarMesin(m);
        gambarTitik(m);
        gambarKartu(m);
    }

    function pilihTitik(id) {
        aktif = id;
        gambar();
    }

    function selesaiPindai() {
        if (titikTampil) {
            return;
        }
        titikTampil = true;
        svg.querySelector('[data-penunjuk]')?.classList.replace('opacity-0', 'opacity-100');
        aktif = aktif ?? 'motor';
        gambar();
    }

    kartu.addEventListener('click', (e) => {
        const pilih = e.target.closest('[data-pilih-mesin]');
        if (pilih) {
            idMesin = Number(pilih.dataset.pilihMesin);
            gambar();
            return;
        }
        if (e.target.closest('[data-alih-mesin]')) {
            daftar = daftar.map((m) => {
                if (m.id !== idMesin) {
                    return m;
                }
                return m.jalan ? { ...m, jalan: false, berhentiSejak: m.menit, alasan: 'Dihentikan dari simulasi' } : { ...m, jalan: true, berhentiSejak: null, alasan: null };
            });
            gambar();
            return;
        }
        if (e.target.closest('[data-ulang-simulasi]')) {
            daftar = AWAL.map((m) => ({ ...m }));
            gambar();
        }
    });

    // Panah kiri/kanan memindah pilihan mesin (pola radiogroup).
    kartu.querySelector('[role="radiogroup"]').addEventListener('keydown', (e) => {
        if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') {
            return;
        }
        e.preventDefault();
        const i = daftar.findIndex((m) => m.id === idMesin);
        idMesin = daftar[(i + (e.key === 'ArrowRight' ? 1 : daftar.length - 1)) % daftar.length].id;
        gambar();
        kartu.querySelector(`[data-pilih-mesin="${idMesin}"]`).focus();
    });

    figur.addEventListener('click', (e) => {
        const tombol = e.target.closest('[data-titik-tombol]');
        if (tombol) {
            const id = tombol.closest('[data-titik]').dataset.titik;
            pilihTitik(aktif === id ? null : id);
            return;
        }
        if (e.target.closest('[data-titik-tutup]')) {
            pilihTitik(null);
        }
    });
    figur.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            pilihTitik(null);
        }
    });

    const sapuan = svg.querySelector('[data-sapuan]');
    if (kurangiGerak || !sapuan) {
        sapuan?.remove();
        selesaiPindai();
    } else {
        sapuan.addEventListener('animationend', () => {
            sapuan.remove();
            selesaiPindai();
        });
        // Cadangan bila animasi tidak berjalan (tab di latar belakang).
        setTimeout(selesaiPindai, 3000);
    }

    gambar();
    setInterval(() => {
        daftar = daftar.map(majukan);
        gambar();
    }, DURASI_TICK_MS);
}

/* --------------------------------------------------------- Tab peran */

function tabPeran() {
    const akar = document.querySelector('[data-tab-peran]');
    if (!akar) {
        return;
    }
    const tombol = [...akar.querySelectorAll('[data-tab-tombol]')];
    const pilih = (id, fokus = false) => {
        tombol.forEach((t) => {
            const dipilih = t.dataset.tabTombol === id;
            t.setAttribute('aria-selected', dipilih ? 'true' : 'false');
            t.tabIndex = dipilih ? 0 : -1;
            if (dipilih && fokus) {
                t.focus();
            }
        });
        akar.querySelectorAll('[data-tab-panel]').forEach((p) => {
            p.hidden = p.dataset.tabPanel !== id;
        });
    };
    tombol.forEach((t) => t.addEventListener('click', () => pilih(t.dataset.tabTombol)));
    akar.querySelector('[role="tablist"]').addEventListener('keydown', (e) => {
        if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') {
            return;
        }
        const i = tombol.findIndex((t) => t.getAttribute('aria-selected') === 'true');
        const berikut = tombol[(i + (e.key === 'ArrowRight' ? 1 : tombol.length - 1)) % tombol.length];
        pilih(berikut.dataset.tabTombol, true);
    });
}

/* -------------------------------------------------- Cuplikan dashboard */

function tampilanCuplikan() {
    const akar = document.querySelector('[data-tampilan-cuplikan]');
    if (!akar) {
        return;
    }
    akar.querySelectorAll('[data-pilih-tampilan]').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const nilai = tombol.dataset.pilihTampilan;
            akar.querySelectorAll('[data-pilih-tampilan]').forEach((t) => t.setAttribute('aria-selected', t === tombol ? 'true' : 'false'));
            akar.querySelectorAll('[data-tampilan]').forEach((el) => {
                el.hidden = el.dataset.tampilan !== nilai;
                el.classList.toggle('flex', el.dataset.tampilan === nilai && el.dataset.tampilan === 'grafik');
            });
        });
    });
}

/* ------------------------------------------------------ Karosel lini */

function karosel() {
    const geser = document.querySelectorAll('[data-geser]');
    if (!geser.length) {
        return;
    }
    const wadah = () => document.querySelector('[data-karosel]');
    const perbarui = () => {
        const el = wadah();
        if (!el) {
            return;
        }
        const maks = el.scrollWidth - el.clientWidth;
        const kemajuan = maks > 0 ? el.scrollLeft / maks : 1;
        document.querySelector('[data-progres-karosel]').style.transform = `scaleX(${kemajuan})`;
        geser.forEach((b) => {
            b.disabled = b.dataset.geser === '-1' ? kemajuan <= 0.01 : kemajuan >= 0.99;
        });
    };
    const pasang = () => {
        wadah()?.addEventListener('scroll', perbarui, { passive: true });
        perbarui();
    };
    geser.forEach((b) =>
        b.addEventListener('click', () => {
            const el = wadah();
            const kartu = el?.querySelector('li');
            el?.scrollBy({ left: Number(b.dataset.geser) * ((kartu?.offsetWidth ?? 320) + 20), behavior: kurangiGerak ? 'auto' : 'smooth' });
        }),
    );
    window.addEventListener('resize', perbarui);
    // Daftar mesin diganti saat pembaruan otomatis: pasang ulang dan pertahankan posisi gulir.
    let posisi = 0;
    wadah()?.addEventListener('scroll', () => (posisi = wadah().scrollLeft), { passive: true });
    document.addEventListener('halaman:diperbarui', () => {
        const el = wadah();
        if (el) {
            el.scrollLeft = posisi;
            el.addEventListener('scroll', () => (posisi = el.scrollLeft), { passive: true });
        }
        pasang();
    });
    pasang();
}

/* ------------------------------------------------- Form contoh downtime */

function formContohDowntime() {
    const form = document.querySelector('[data-form-contoh-downtime]');
    if (!form) {
        return;
    }
    const tandai = (nama, salah) => {
        const pesan = form.querySelector(`[data-salah="${nama}"]`);
        const kolom = form.elements.namedItem(nama);
        pesan.hidden = !salah;
        if (salah) {
            kolom.setAttribute('aria-invalid', 'true');
        } else {
            kolom.removeAttribute('aria-invalid');
        }
    };
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const mesin = form.elements.namedItem('mesin');
        const alasan = form.elements.namedItem('alasan');
        const mulai = form.elements.namedItem('mulai');
        const salahMesin = !mesin.value;
        const salahAlasan = alasan.value.trim().length < 3;
        tandai('mesin', salahMesin);
        tandai('alasan', salahAlasan);
        if (salahMesin || salahAlasan) {
            return;
        }
        const nama = mesin.selectedOptions[0]?.dataset.nama ?? '';
        tampilkanToast({
            type: 'success',
            title: 'Downtime tercatat',
            description: `${nama} berhenti sejak pukul ${mulai.value.replace(':', '.')}. Ini contoh, data belum dikirim ke server.`,
        });
        alasan.value = '';
    });
}

header();
heroSimulasi();
tabPeran();
tampilanCuplikan();
karosel();
formContohDowntime();
