import { Head, Link, router } from '@inertiajs/react';
import { ExternalLink, LoaderCircle, Search } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import { SpeakButton } from '@/components/student/speak-button';
import { VocabularyTabs } from '@/components/student/vocabulary-tabs';
import { dictionary } from '@/routes';

type Entry = {
    word: string;
    phonetic: string | null;
    translation: string | null;
    translation_verified: boolean;
    meanings: {
        part_of_speech: string;
        definitions: { text: string; example: string | null }[];
    }[];
    base_word: string | null;
    audio: { url: string; source_url: string };
    source_url: string;
};

type Props = {
    query: string;
    status: 'ok' | 'not_found' | 'unavailable' | 'invalid' | null;
    entry: Entry | null;
};

const messages = {
    not_found: 'Kata ini tidak ada di kamus. Coba periksa ejaannya.',
    unavailable: 'Kamus sedang tidak bisa dihubungi. Coba lagi sebentar lagi.',
    invalid: 'Ketik kata dalam bahasa Inggris, tanpa angka atau simbol.',
};

const partsOfSpeech: Record<string, string> = {
    noun: 'Kata benda',
    verb: 'Kata kerja',
    adjective: 'Kata sifat',
    adverb: 'Kata keterangan',
    pronoun: 'Kata ganti',
    preposition: 'Kata depan',
    conjunction: 'Kata hubung',
    interjection: 'Kata seru',
    phrase: 'Ungkapan',
};

const googleUrl = (word: string) =>
    `https://translate.google.com/?sl=en&tl=id&op=translate&text=${encodeURIComponent(word)}`;

export default function DictionaryPage({ query, status, entry }: Props) {
    const [value, setValue] = useState(query);
    const [loading, setLoading] = useState(false);

    useEffect(() => setValue(query), [query]);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const q = value.trim();
        if (!q) return;
        router.get(
            dictionary.url(),
            { q },
            {
                preserveState: true,
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    };

    return (
        <>
            <Head title={entry ? `${entry.word} · Kamus` : 'Kamus'} />
            <VocabularyTabs active="dictionary" />
            <h1 className="text-2xl font-bold tracking-tight">Kamus</h1>
            <p className="mt-1 text-muted-foreground">
                Cari arti dan pelafalan kata bahasa Inggris apa saja.
            </p>

            <form onSubmit={submit} className="mt-5 flex gap-2">
                <input
                    type="search"
                    value={value}
                    onChange={(e) => setValue(e.target.value)}
                    placeholder="Contoh: library"
                    aria-label="Kata bahasa Inggris"
                    maxLength={60}
                    autoCapitalize="none"
                    autoComplete="off"
                    lang="en"
                    className="h-12 min-w-0 flex-1 rounded-xl border bg-card px-4 text-base outline-none focus-visible:ring-2 focus-visible:ring-ring"
                />
                <button
                    type="submit"
                    disabled={loading || !value.trim()}
                    className="flex h-12 items-center gap-2 rounded-xl bg-primary px-5 font-semibold text-primary-foreground disabled:opacity-50"
                >
                    {loading ? (
                        <LoaderCircle className="size-5 animate-spin" />
                    ) : (
                        <Search className="size-5" />
                    )}
                    Cari
                </button>
            </form>

            <div aria-live="polite" aria-busy={loading} className="mt-6">
                {entry && <EntryCard key={entry.word} entry={entry} />}
                {status && status !== 'ok' && (
                    <div className="rounded-xl border border-dashed p-6 text-center text-muted-foreground">
                        <p>{messages[status]}</p>
                        {status !== 'invalid' && <GoogleLink word={query} />}
                    </div>
                )}
            </div>
        </>
    );
}

function EntryCard({ entry }: { entry: Entry }) {
    const recorded = useRecording(entry.audio.url);
    const audioUrl = recorded ? entry.audio.url : null;

    return (
        <article className="animate-in rounded-2xl bg-card p-5 shadow-xs duration-200 fade-in">
            <div className="flex items-start gap-2">
                <div className="min-w-0 flex-1">
                    <h2 lang="en" className="text-2xl font-bold break-words">
                        {entry.word}
                    </h2>
                    {entry.phonetic && (
                        <p className="text-muted-foreground">
                            {entry.phonetic}
                        </p>
                    )}
                </div>
                <SpeakButton text={entry.word} audioUrl={audioUrl} slow />
                <SpeakButton text={entry.word} audioUrl={audioUrl} />
            </div>

            <div className="mt-4 rounded-xl bg-primary/10 p-4">
                <p className="text-sm text-muted-foreground">Arti</p>
                <p className="text-xl font-semibold break-words">
                    {entry.translation ?? 'Belum ada terjemahan'}
                </p>
                {entry.translation && !entry.translation_verified && (
                    <p className="mt-1 text-sm text-muted-foreground">
                        Terjemahan otomatis, bisa kurang tepat.
                    </p>
                )}
                <GoogleLink word={entry.word} />
            </div>

            {entry.base_word && entry.base_word !== entry.word && (
                <p className="mt-4 text-sm">
                    Bentuk lain dari{' '}
                    <Link
                        href={dictionary.url({ query: { q: entry.base_word } })}
                        className="font-semibold text-primary"
                    >
                        {entry.base_word}
                    </Link>
                </p>
            )}

            {entry.meanings.map((meaning) => (
                <section key={meaning.part_of_speech} className="mt-5">
                    <h3 className="text-sm font-semibold text-primary">
                        {partsOfSpeech[meaning.part_of_speech] ??
                            meaning.part_of_speech}
                    </h3>
                    <ol
                        lang="en"
                        className="mt-1 list-decimal space-y-2 pl-5 text-sm"
                    >
                        {meaning.definitions.map((definition, i) => (
                            <li key={i}>
                                {definition.text}
                                {definition.example && (
                                    <div className="mt-1 flex items-center gap-2 rounded-lg bg-muted py-1 pr-1 pl-3">
                                        <p className="min-w-0 flex-1 py-1">
                                            {definition.example}
                                        </p>
                                        <SpeakButton
                                            text={definition.example}
                                            className="bg-transparent"
                                        />
                                    </div>
                                )}
                            </li>
                        ))}
                    </ol>
                </section>
            ))}

            {/* Pencantuman sumber diwajibkan oleh lisensi CC BY-SA. */}
            <p className="mt-6 border-t pt-3 text-xs text-muted-foreground">
                Sumber: <Source href={entry.source_url}>Wiktionary</Source> (CC
                BY-SA 4.0) lewat{' '}
                <Source href="https://freedictionaryapi.com">
                    FreeDictionaryAPI.com
                </Source>
                , terjemahan{' '}
                <Source href="https://mymemory.translated.net">MyMemory</Source>
                {recorded && (
                    <>
                        , rekaman{' '}
                        <Source href={entry.audio.source_url}>
                            Wikimedia Commons
                        </Source>
                    </>
                )}
                .
            </p>
        </article>
    );
}

function Source({ href, children }: { href: string; children: string }) {
    return (
        <a
            href={href}
            target="_blank"
            rel="noopener noreferrer"
            className="underline"
        >
            {children}
        </a>
    );
}

function GoogleLink({ word }: { word: string }) {
    return (
        <a
            href={googleUrl(word)}
            target="_blank"
            rel="noopener noreferrer"
            className="mt-2 inline-flex min-h-10 items-center gap-1.5 text-sm font-medium text-primary"
        >
            Bandingkan di Google Terjemahan{' '}
            <ExternalLink className="size-3.5" />
        </a>
    );
}

/** Tidak semua kata punya rekaman; kalau tidak ada, dipakai suara dari perangkat. */
function useRecording(url: string): boolean {
    const [available, setAvailable] = useState(false);

    useEffect(() => {
        const audio = new Audio();
        audio.preload = 'metadata';
        audio.onloadedmetadata = () => setAvailable(true);
        audio.src = url;

        return () => {
            audio.onloadedmetadata = null;
            audio.removeAttribute('src');
        };
    }, [url]);

    return available;
}
