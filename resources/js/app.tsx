import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import StudentLayout from '@/layouts/student-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [StudentLayout, SettingsLayout];
            default:
                return StudentLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#3E4095',
    },
});

// This will set light / dark mode on load...
initializeTheme();

// PWA: daftarkan service worker (hanya build produksi).
if (import.meta.env.PROD && 'serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        void navigator.serviceWorker.register('/sw.js', { scope: '/' });
    });
}

// Saat development (`composer run dev`), cabut service worker sisa build produksi
// supaya tidak menampilkan halaman offline atau aset lama dari cache.
if (import.meta.env.DEV && 'serviceWorker' in navigator) {
    void navigator.serviceWorker
        .getRegistrations()
        .then(async (registrations) => {
            if (registrations.length === 0) {
                return;
            }

            await Promise.all(registrations.map((r) => r.unregister()));
            const keys = await caches.keys();
            await Promise.all(keys.map((key) => caches.delete(key)));
        });
}
