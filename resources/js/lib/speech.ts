import { toast } from 'sonner';

let audio: HTMLAudioElement | null = null;
let onStop: (() => void) | null = null;

export function stopSpeaking() {
    audio?.pause();
    audio = null;
    if ('speechSynthesis' in window) window.speechSynthesis.cancel();
    onStop?.();
    onStop = null;
}

/** Daftar suara browser dimuat belakangan, jadi tunggu sebentar pada pemakaian pertama. */
function loadVoices(): Promise<SpeechSynthesisVoice[]> {
    const synth = window.speechSynthesis;
    const voices = synth.getVoices();
    if (voices.length > 0) return Promise.resolve(voices);

    return new Promise((resolve) => {
        const done = () => {
            window.clearTimeout(timer);
            synth.removeEventListener('voiceschanged', done);
            resolve(synth.getVoices());
        };
        const timer = window.setTimeout(done, 1000);
        synth.addEventListener('voiceschanged', done);
    });
}

const langOf = (v: SpeechSynthesisVoice) => v.lang.replace('_', '-');

function englishVoice(voices: SpeechSynthesisVoice[]) {
    const us = voices.filter((v) => langOf(v) === 'en-US');

    return (
        us.find((v) => /natural|google|samantha/i.test(v.name)) ??
        us[0] ??
        voices.find((v) => langOf(v).startsWith('en'))
    );
}

/** Putar rekaman guru jika ada; kalau tidak, pakai suara bahasa Inggris dari perangkat. */
export async function speak(
    text: string,
    options: { audioUrl?: string | null; slow?: boolean; onEnd: () => void },
) {
    stopSpeaking();
    const { onEnd } = options;
    onStop = onEnd;
    const isCurrent = () => onStop === onEnd;
    const finish = () => {
        if (isCurrent()) stopSpeaking();
    };
    const fail = (message: string) => {
        if (!isCurrent()) return;
        stopSpeaking();
        toast.error(message);
    };

    if (options.audioUrl) {
        audio = new Audio(options.audioUrl);
        audio.playbackRate = options.slow ? 0.7 : 1;
        audio.onended = finish;
        audio.play().catch(() => {
            // Rekaman tidak bisa dimuat (mis. sedang offline): pakai suara perangkat.
            if (isCurrent()) {
                onStop = null; // tombol tetap menyala selama suara pengganti diputar
                void speak(text, { slow: options.slow, onEnd });
            }
        });

        return;
    }

    if (!('speechSynthesis' in window)) {
        fail('Browser ini belum mendukung suara pelafalan.');

        return;
    }

    const voices = await loadVoices();
    if (!isCurrent()) return;

    const voice = englishVoice(voices);
    if (voices.length > 0 && !voice) {
        // Suara bahasa lain akan mengajarkan pelafalan yang salah.
        fail('Perangkat ini belum punya suara bahasa Inggris.');

        return;
    }

    const utterance = new SpeechSynthesisUtterance(text);
    utterance.lang = voice?.lang ?? 'en-US';
    if (voice) utterance.voice = voice;
    utterance.rate = options.slow ? 0.55 : 0.95;
    utterance.onend = finish;
    utterance.onerror = (e) => {
        if (e.error !== 'canceled' && e.error !== 'interrupted') {
            fail('Suara pelafalan gagal diputar.');
        }
    };
    window.speechSynthesis.speak(utterance);
}
