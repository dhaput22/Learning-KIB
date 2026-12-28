import { ChevronLeft, ChevronRight, Layers, List } from 'lucide-react';
import { useState } from 'react';
import { SpeakButton } from '@/components/student/speak-button';
import { cn } from '@/lib/utils';
import type { VocabularyItem } from '@/types';

export function Vocabulary({
    title,
    items,
}: {
    title: string;
    items: VocabularyItem[];
}) {
    const [mode, setMode] = useState<'list' | 'cards'>('list');

    return (
        <section>
            <div className="mb-3 flex items-center justify-between gap-3">
                <h2 className="text-lg font-semibold">{title}</h2>
                <button
                    type="button"
                    onClick={() => setMode(mode === 'list' ? 'cards' : 'list')}
                    className="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg border bg-background px-3 text-sm font-medium"
                >
                    {mode === 'list' ? (
                        <>
                            <Layers className="size-4" /> Flashcard
                        </>
                    ) : (
                        <>
                            <List className="size-4" /> Daftar
                        </>
                    )}
                </button>
            </div>

            {mode === 'cards' ? (
                <Flashcards items={items} />
            ) : (
                <ul className="divide-y rounded-xl border bg-background">
                    {items.map((item, i) => (
                        <li key={i} className="p-4">
                            <div className="flex items-center gap-2">
                                <div className="min-w-0 flex-1">
                                    <p
                                        lang="en"
                                        className="font-semibold break-words"
                                    >
                                        {item.text}
                                    </p>
                                    {item.phonetic && (
                                        <p className="text-sm text-muted-foreground">
                                            {item.phonetic}
                                        </p>
                                    )}
                                    <p className="text-sm">{item.meaning}</p>
                                </div>
                                <SpeakButton
                                    text={item.text}
                                    audioUrl={item.audio_url}
                                    slow
                                />
                                <SpeakButton
                                    text={item.text}
                                    audioUrl={item.audio_url}
                                />
                            </div>
                            <Example item={item} className="mt-3" />
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

function Example({
    item,
    className,
}: {
    item: VocabularyItem;
    className?: string;
}) {
    if (!item.example) return null;

    return (
        <div
            className={cn(
                'flex items-center gap-2 rounded-lg bg-muted py-1 pr-1 pl-3 text-left text-sm',
                className,
            )}
        >
            <div className="min-w-0 flex-1 py-1">
                <p lang="en">{item.example}</p>
                {item.example_meaning && (
                    <p className="text-muted-foreground">
                        {item.example_meaning}
                    </p>
                )}
            </div>
            <SpeakButton text={item.example} className="bg-transparent" />
        </div>
    );
}

function Flashcards({ items }: { items: VocabularyItem[] }) {
    const [index, setIndex] = useState(0);
    const [open, setOpen] = useState(false);
    const item = items[index];

    const go = (step: number) => {
        setIndex((index + step + items.length) % items.length);
        setOpen(false);
    };

    return (
        <div>
            <div
                key={index}
                className="flex min-h-72 animate-in flex-col items-center justify-center gap-4 rounded-2xl border-2 border-primary/20 bg-background p-5 text-center duration-200 fade-in"
            >
                <div>
                    <p lang="en" className="text-3xl font-bold break-words">
                        {item.text}
                    </p>
                    {item.phonetic && (
                        <p className="mt-1 text-muted-foreground">
                            {item.phonetic}
                        </p>
                    )}
                </div>
                <div className="flex gap-3">
                    <SpeakButton
                        text={item.text}
                        audioUrl={item.audio_url}
                        slow
                    />
                    <SpeakButton text={item.text} audioUrl={item.audio_url} />
                </div>
                {open ? (
                    <div className="w-full animate-in space-y-3 fade-in">
                        <p className="text-lg font-medium">{item.meaning}</p>
                        <Example item={item} />
                    </div>
                ) : (
                    <button
                        type="button"
                        onClick={() => setOpen(true)}
                        className="h-11 rounded-lg px-4 font-medium text-primary hover:bg-primary/10"
                    >
                        Lihat arti
                    </button>
                )}
            </div>
            <div className="mt-3 flex items-center justify-between">
                <button
                    type="button"
                    onClick={() => go(-1)}
                    aria-label="Kartu sebelumnya"
                    className="flex size-12 items-center justify-center rounded-xl border bg-background"
                >
                    <ChevronLeft className="size-5" />
                </button>
                <span className="text-sm text-muted-foreground tabular-nums">
                    {index + 1} / {items.length}
                </span>
                <button
                    type="button"
                    onClick={() => go(1)}
                    aria-label="Kartu berikutnya"
                    className="flex size-12 items-center justify-center rounded-xl border bg-background"
                >
                    <ChevronRight className="size-5" />
                </button>
            </div>
        </div>
    );
}
