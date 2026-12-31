(() => {
    const akar = document.getElementById('ujian');
    const lencana = document.getElementById('jumlah-keluar');
    if (!akar?.dataset.logUrl) return;

    let keluar = null;
    const antrean = [];
    let mengirim = false;

    async function kirim() {
        if (mengirim) return;
        mengirim = true;

        while (antrean.length) {
            try {
                const res = await fetch(akar.dataset.logUrl, {
                    method: 'POST',
                    keepalive: true,
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': akar.dataset.csrf,
                    },
                    body: JSON.stringify(antrean[0]),
                });
                // Gangguan sementara: coba lagi nanti
                if (res.status === 429 || res.status >= 500) break;
                if (res.ok && lencana) lencana.textContent = (await res.json()).jumlah;
                antrean.shift();
            } catch {
                break;
            }
        }
        mengirim = false;
    }

    function pergi(jenis) {
        keluar ??= { sejak: Date.now(), jenis };
        if (jenis === 'pindah_tab') keluar.jenis = jenis;
    }

    function kembali() {
        if (!keluar) return;
        const durasi = Math.round((Date.now() - keluar.sejak) / 1000);
        if (durasi >= 1) antrean.push({ kejadian: keluar.jenis, durasi });
        keluar = null;
        kirim();
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) pergi('pindah_tab');
        else if (document.hasFocus()) kembali();
    });
    window.addEventListener('blur', () => pergi('pindah_jendela'));
    window.addEventListener('focus', kembali);
    window.addEventListener('pointerdown', kembali);
    window.addEventListener('pagehide', kembali);
    window.addEventListener('online', kirim);
    setInterval(kirim, 10000);
})();