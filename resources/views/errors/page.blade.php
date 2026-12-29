{{-- Berdiri sendiri (tanpa Vite, sesi, dan database) supaya tetap tampil saat aplikasi bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#3E4095">
    <title>{{ $title }} - KIB English</title>
    <style>
        :root { color-scheme: light dark; }
        body { margin: 0; min-height: 100svh; display: grid; place-items: center; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background: #f8fafc; color: #0f172a; }
        @media (prefers-color-scheme: dark) { body { background: #0a0a0a; color: #f1f5f9; } p { color: #94a3b8 !important; } }
        main { max-width: 22rem; padding: 2rem 1.5rem; text-align: center; }
        img { display: block; width: 4rem; height: 4rem; margin: 0 auto 1.25rem; }
        h1 { font-size: 1.375rem; margin: 0 0 .5rem; }
        p { margin: 0 0 1.5rem; line-height: 1.6; color: #475569; }
        a { display: block; line-height: 3.5rem; border-radius: .75rem; background: #3E4095; color: #fff; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <img src="/images/kib-logo-128.webp" alt="Logo KIB" width="64" height="64">
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        {{-- _top: halaman ini bisa tampil di dalam dialog (iframe) milik Inertia. --}}
        <a href="/" target="_top">Ke halaman utama</a>
    </main>
</body>
</html>
