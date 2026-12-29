/** Pesan dari paket passkey berbahasa Inggris; yang umum muncul diterjemahkan di sini. */
const messages: Record<string, string> = {
    'The passkey operation was cancelled.': 'Passkey dibatalkan.',
    'This device is already registered as a passkey.':
        'Perangkat ini sudah terdaftar sebagai passkey.',
    'Passkeys are not supported in this browser.':
        'Browser ini belum mendukung passkey.',
    'An unknown error occurred.': 'Passkey gagal dipakai. Coba lagi.',
};

export function passkeyErrorMessage(error: string): string {
    return messages[error] ?? error;
}
