(() => {
    const akar = document.getElementById('ujian');
    const soal = [...akar.querySelectorAll('.soal')];
    if (!soal.length) return;
    const nomor = [...akar.querySelectorAll('.nomor')];
    const status = document.getElementById('status-simpan');
    const tombolRagu = document.getElementById('ragu');
    const belumTersimpan = new Set();
    const jeda = new Map();
    let aktif = 0;
    let antrean = Promise.resolve();
    let berhenti = false;

    const nilai = (el) => el.dataset.tipe === 'esai'
        ? el.querySelector('textarea').value
        : [...el.querySelectorAll('input:checked')].map((i) => Number(i.value));

    const dijawab = (el) => {
        const v = nilai(el);
        return typeof v === 'string' ? v.trim() !== '' : v.length > 0;
    };

    function gambar() {
        const hitung = { dijawab: 0, ragu: 0, belum: 0 };

        soal.forEach((el, i) => {
            const ragu = el.dataset.ragu === '1';
            const isi = dijawab(el);
            hitung[ragu ? 'ragu' : isi ? 'dijawab' : 'belum']++;

            const warna = i === aktif ? 'btn-primary' : ragu ? 'btn-accent' : isi ? 'btn-success' : 'btn-masuk';
            const label = ragu ? 'ragu-ragu' : isi ? 'sudah dijawab' : 'belum dijawab';
            nomor[i].className = `btn nomor ${warna}`;
            nomor[i].setAttribute('aria-label', `Soal ${i + 1}, ${label}`);
            el.hidden = i !== aktif;
        });

        Object.entries(hitung).forEach(([k, v]) => { document.getElementById(`jml-${k}`).textContent = v; });

        const posisi = document.getElementById('posisi');
        if (posisi) posisi.textContent = `Soal ${aktif + 1} / ${soal.length}`;

        const raguAktif = soal[aktif]?.dataset.ragu === '1';
        tombolRagu.classList.toggle('btn-accent', raguAktif);
        tombolRagu.classList.toggle('btn-masuk', !raguAktif);
        tombolRagu.setAttribute('aria-pressed', raguAktif);
        document.getElementById('sebelumnya').disabled = aktif === 0;
        document.getElementById('selanjutnya').disabled = aktif >= soal.length - 1;
        // Aktif hanya di soal terakhir
        document.getElementById('selesai').disabled = aktif !== soal.length - 1;
    }

    async function kirim(el) {
        if (berhenti) return;

        const body = JSON.stringify({ jawaban: nilai(el), ragu_ragu: el.dataset.ragu === '1' });

        try {
            const res = await fetch(el.dataset.url, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': akar.dataset.csrf,
                },
                body,
            });

            if ([401, 403, 409, 410, 419].includes(res.status)) {
                berhenti = true;
                const data = await res.json().catch(() => ({}));
                status.textContent = data.pesan || 'Tidak bisa menyimpan. Muat ulang halaman.';
                if (data.redirect) window.location.assign(data.redirect);
                return;
            }
            if (!res.ok) throw new Error(res.status);

            if (body === JSON.stringify({ jawaban: nilai(el), ragu_ragu: el.dataset.ragu === '1' })) {
                belumTersimpan.delete(el);
            }
            status.textContent = belumTersimpan.size ? 'Menyimpan...' : 'Tersimpan';
        } catch {
            status.textContent = 'Belum tersimpan, mencoba lagi...';
        }
    }

    function simpan(el) {
        belumTersimpan.add(el);
        status.textContent = 'Menyimpan...';
        antrean = antrean.then(() => kirim(el));
        gambar();
    }

    akar.addEventListener('change', (e) => {
        const el = e.target.closest('.soal');
        if (!el) return;
        clearTimeout(jeda.get(el));
        simpan(el);
    });

    akar.addEventListener('input', (e) => {
        if (e.target.tagName !== 'TEXTAREA') return;
        const el = e.target.closest('.soal');
        belumTersimpan.add(el);
        status.textContent = 'Menyimpan...';
        clearTimeout(jeda.get(el));
        jeda.set(el, setTimeout(() => simpan(el), 800));
        gambar();
    });

    tombolRagu.addEventListener('click', () => {
        const el = soal[aktif];
        el.dataset.ragu = el.dataset.ragu === '1' ? '0' : '1';
        simpan(el);
    });

    const buka = (i) => { aktif = i; gambar(); };
    nomor.forEach((tombol, i) => tombol.addEventListener('click', () => buka(i)));
    document.getElementById('sebelumnya').addEventListener('click', () => buka(aktif - 1));
    document.getElementById('selanjutnya').addEventListener('click', () => buka(aktif + 1));

    setInterval(() => belumTersimpan.forEach((el) => {
        antrean = antrean.then(() => (belumTersimpan.has(el) ? kirim(el) : null));
    }), 5000);

    window.addEventListener('online', () => belumTersimpan.forEach((el) => {
        antrean = antrean.then(() => kirim(el));
    }));

    function tuntaskan() {
        belumTersimpan.forEach((el) => {
            clearTimeout(jeda.get(el));
            antrean = antrean.then(() => kirim(el));
        });
        return antrean;
    }

    const dialog = document.getElementById('konfirmasi');
    const form = document.getElementById('form-selesai');

    document.getElementById('selesai').addEventListener('click', () => {
        const angka = (id) => document.getElementById(id).textContent;
        document.getElementById('ringkasan').textContent =
            `Dijawab: ${angka('jml-dijawab')}, ragu-ragu: ${angka('jml-ragu')}, belum dijawab: ${angka('jml-belum')}.`;
        document.getElementById('gagal-kumpul').hidden = true;
        dialog.showModal();
    });
    document.getElementById('batal').addEventListener('click', () => dialog.close());

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        await tuntaskan();

        if (belumTersimpan.size && !berhenti) {
            document.getElementById('gagal-kumpul').hidden = false;
            return;
        }
        berhenti = true;
        form.submit();
    });

    // Waktu habis: simpan dulu 3 detik sebelumnya, server yang menutup sesi
    const sisa = Number(document.getElementById('panel-sesi-ujian').dataset.sisaDetik);
    setTimeout(tuntaskan, Math.max(0, sisa - 3) * 1000);
    setTimeout(() => { berhenti = true; }, sisa * 1000);

    window.addEventListener('beforeunload', (e) => {
        if (belumTersimpan.size && !berhenti) e.preventDefault();
    });

    gambar();
})();