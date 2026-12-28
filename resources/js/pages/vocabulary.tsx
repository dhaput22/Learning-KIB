import { Head, Link } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { Vocabulary } from '@/components/student/vocabulary';
import { VocabularyTabs } from '@/components/student/vocabulary-tabs';
import { dictionary } from '@/routes';
import type { VocabularyItem } from '@/types';

type Props = {
    groups: {
        lesson: { id: number; title: string };
        items: VocabularyItem[];
    }[];
};

export default function VocabularyPage({ groups }: Props) {
    const [query, setQuery] = useState('');
    const q = query.trim().toLowerCase();
    const shown = groups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) =>
                `${item.text} ${item.meaning}`.toLowerCase().includes(q),
            ),
        }))
        .filter((group) => group.items.length > 0);

    return (
        <>
            <Head title="Kosakata" />
            <VocabularyTabs active="vocabulary" />
            <h1 className="text-2xl font-bold tracking-tight">Kosakata</h1>
            <p className="mt-1 text-muted-foreground">
                Dengarkan pelafalannya, lalu tirukan.
            </p>

            {groups.length === 0 ? (
                <p className="mt-6 rounded-xl border border-dashed p-6 text-center text-muted-foreground">
                    Belum ada kosakata di level kamu.
                </p>
            ) : (
                <>
                    <label className="mt-5 flex h-12 items-center gap-2 rounded-xl border bg-card px-3 focus-within:ring-2 focus-within:ring-ring">
                        <Search className="size-5 text-muted-foreground" />
                        <input
                            type="search"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder="Cari kata atau arti"
                            aria-label="Cari kosakata"
                            className="h-full min-w-0 flex-1 bg-transparent text-base outline-none"
                        />
                    </label>
                    {q && (
                        <Link
                            href={dictionary.url({
                                query: { q: query.trim() },
                            })}
                            className="mt-3 inline-flex min-h-10 items-center text-sm font-medium text-primary"
                        >
                            Cari “{query.trim()}” di Kamus →
                        </Link>
                    )}
                    <div className="mt-6 space-y-8">
                        {shown.map((group) => (
                            <Vocabulary
                                // Hasil pencarian baru → flashcard mulai dari awal.
                                key={`${group.lesson.id}-${q}`}
                                title={group.lesson.title}
                                items={group.items}
                            />
                        ))}
                        {shown.length === 0 && (
                            <p className="text-center text-muted-foreground">
                                Kata “{query}” belum ada di kosakata KIB.
                            </p>
                        )}
                    </div>
                </>
            )}
        </>
    );
}
