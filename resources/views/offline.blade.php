<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#3E4095">
    <title>Sedang offline — KIB English</title>
    <style>
        :root { color-scheme: light dark; }
        body { margin: 0; min-height: 100svh; display: grid; place-items: center; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background: #f8fafc; color: #0f172a; }
        @media (prefers-color-scheme: dark) { body { background: #0a0a0a; color: #f1f5f9; } p { color: #94a3b8 !important; } }
        main { max-width: 22rem; padding: 2rem 1.5rem; text-align: center; }
        .icon { display: block; width: 4rem; height: 4rem; margin: 0 auto 1.25rem; }
        h1 { font-size: 1.375rem; margin: 0 0 .5rem; }
        p { margin: 0 0 1.5rem; line-height: 1.6; color: #475569; }
        button { width: 100%; height: 3.5rem; border: 0; border-radius: .75rem; background: #3E4095; color: #fff; font-size: 1rem; font-weight: 600; cursor: pointer; }
        .hint { margin: 1rem 0 0; font-size: .8125rem; color: #94a3b8; }
    </style>
</head>
<body>
    <main>
        {{-- Logo disematkan (data URI) supaya tetap tampil saat benar-benar offline. --}}
        <img class="icon" src="data:image/webp;base64,{{ base64_encode(file_get_contents(public_path('images/kib-logo-128.webp'))) }}" alt="Logo KIB" width="64" height="64">
        <h1 id="title">Kamu sedang offline</h1>
        <p id="message">Periksa koneksi internet, lalu coba lagi. Progres belajarmu tetap aman tersimpan.</p>
        <button type="button" onclick="location.reload()">Coba lagi</button>
        <p class="hint">Halaman akan dimuat ulang otomatis saat koneksi kembali.</p>
    </main>
    <script>
        (function () {
            // Dibuka langsung di /offline (bukan sebagai pengganti halaman lain): jangan apa-apa.
            if (location.pathname === '/offline') {
                return;
            }

            // Internet ada tapi server tidak menjawab (mis. server sedang mati / di-restart).
            if (navigator.onLine) {
                document.getElementById('title').textContent = 'Server belum bisa dihubungi';
                document.getElementById('message').textContent = 'Internetmu tersambung, tapi server KIB English sedang tidak merespons. Coba lagi sebentar lagi.';
            }

            // Cek berkala; begitu server menjawab, muat ulang halaman yang tadi dibuka.
            function check() {
                fetch('/up', { cache: 'no-store' })
                    .then(function (r) { if (r.ok) location.reload(); })
                    .catch(function () {});
            }
            window.addEventListener('online', check);
            setInterval(check, 5000);
        })();
    </script>
</body>
</html>
