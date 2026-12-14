import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { VitePWA } from 'vite-plugin-pwa';
import { defineConfig, lazyPlugins } from 'vite-plus';

/**
 * PWA siswa. sw.js & manifest.webmanifest dibangun ke public/build lalu disajikan
 * Laravel dari root (/sw.js, /manifest.webmanifest — routes/web.php) supaya scope-nya seluruh situs.
 * Yang di-cache hanya aset statis & gambar materi, bukan halaman/data pribadi.
 */
function kibPwa() {
    const offlineRevision = createHash('md5')
        .update(readFileSync('resources/views/offline.blade.php'))
        .digest('hex');

    return VitePWA({
        injectRegister: null, // didaftarkan manual di app.tsx
        registerType: 'autoUpdate',
        filename: 'sw.js',
        manifestFilename: 'manifest.webmanifest',
        scope: '/',
        manifest: {
            id: '/dashboard',
            name: 'KIB English',
            short_name: 'KIB English',
            description: 'Belajar bahasa Inggris bersama KIB.',
            lang: 'id',
            start_url: '/dashboard',
            scope: '/',
            display: 'standalone',
            orientation: 'portrait',
            background_color: '#ffffff',
            theme_color: '#3E4095', // warna logo KIB
            icons: [
                {
                    src: '/icons/icon-192.png',
                    sizes: '192x192',
                    type: 'image/png',
                },
                {
                    src: '/icons/icon-512.png',
                    sizes: '512x512',
                    type: 'image/png',
                },
                {
                    src: '/icons/icon-maskable-512.png',
                    sizes: '512x512',
                    type: 'image/png',
                    purpose: 'maskable',
                },
            ],
        },
        workbox: {
            inlineWorkboxRuntime: true,
            cleanupOutdatedCaches: true,
            clientsClaim: true,
            skipWaiting: true,
            navigateFallback: null,
            // Aset siswa saja; CSS tema Filament (besar) tidak di-precache.
            globPatterns: ['assets/**/*.{js,css,woff2}'],
            // PDF.js (~1,8 MB) hanya diunduh saat lesson berisi PDF dibuka, tidak di-precache.
            globIgnores: [
                'assets/theme-*.css',
                'assets/pdf-*.js',
                'assets/pdf.worker*',
            ],
            modifyURLPrefix: { 'assets/': '/build/assets/' },
            additionalManifestEntries: [
                { url: '/offline', revision: offlineRevision },
            ],
            runtimeCaching: [
                {
                    // Halaman: selalu dari jaringan; jika offline tampilkan /offline.
                    urlPattern: ({ request, url }) =>
                        request.mode === 'navigate' &&
                        !url.pathname.startsWith('/admin'),
                    handler: 'NetworkOnly',
                    options: { precacheFallback: { fallbackURL: '/offline' } },
                },
                {
                    urlPattern: ({ url }) =>
                        url.pathname.startsWith('/storage/') &&
                        /\.(png|jpe?g|webp|gif|svg)$/i.test(url.pathname),
                    handler: 'CacheFirst',
                    options: {
                        cacheName: 'kib-images',
                        expiration: {
                            maxEntries: 200,
                            maxAgeSeconds: 60 * 60 * 24 * 30,
                        },
                    },
                },
            ],
        },
    });
}

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.tsx',
                'resources/css/filament/admin/theme.css',
            ],
            refresh: true,
            fonts: [
                bunny('Plus Jakarta Sans', {
                    weights: [400, 500, 600, 700],
                    optimizedFallbacks: false,
                }),
            ],
        }),
        inertia(),
        react({ compiler: true }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
        kibPwa(),
    ]),
    build: {
        // Chunk terbesar adalah PDF.js (~500 KB) yang sudah dimuat terpisah hanya saat dibutuhkan.
        chunkSizeWarningLimit: 600,
    },
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
