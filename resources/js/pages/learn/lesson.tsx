import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    ChevronLeft,
    Eye,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { LessonBlock } from '@/components/student/lesson-block';
import { cn } from '@/lib/utils';
import {
    complete as completeRoute,
    lesson as lessonRoute,
    unit as unitRoute,
} from '@/routes/learn';
import type { LessonBlock as Block } from '@/types';

type Props = {
    lesson: {
        id: number;
        title: string;
        summary: string | null;
        done: boolean;
        position: number | null;
        total: number;
    };
    unit: { id: number; title: string };
    blocks: Block[];
    prev: { id: number; title: string } | null;
    next: { id: number; title: string } | null;
    preview: boolean;
};

export default function LessonPage({
    lesson,
    unit,
    blocks,
    prev,
    next,
    preview,
}: Props) {
    const [done, setDone] = useState(lesson.done);
    const endRef = useRef<HTMLDivElement>(null);

    useEffect(() => setDone(lesson.done), [lesson.id, lesson.done]);

    // Progres tersimpan otomatis saat siswa sampai di akhir lesson.
    useEffect(() => {
        if (done || preview || !endRef.current) return;

        const observer = new IntersectionObserver(
            ([entry]) => {
                if (!entry.isIntersecting) return;
                observer.disconnect();
                setDone(true);
                router.post(
                    completeRoute.url(lesson.id),
                    {},
                    { preserveScroll: true, preserveState: true },
                );
            },
            { rootMargin: '0px 0px -40px 0px' },
        );
        observer.observe(endRef.current);

        return () => observer.disconnect();
    }, [done, preview, lesson.id]);

    return (
        <>
            <Head title={lesson.title} />

            {preview && (
                <div className="mb-4 flex items-center gap-2 rounded-lg bg-amber-100 px-3 py-2 text-sm text-amber-900 dark:bg-amber-500/15 dark:text-amber-200">
                    <Eye className="size-4 shrink-0" />
                    Mode pratinjau guru — progres tidak disimpan.
                </div>
            )}

            <Link
                href={unitRoute(unit.id)}
                className="-ml-2 inline-flex h-10 items-center gap-1 rounded-md px-2 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft className="size-4" /> {unit.title}
            </Link>

            <header className="mt-1">
                {lesson.position && (
                    <p className="text-sm font-medium text-primary">
                        Lesson {lesson.position} dari {lesson.total}
                    </p>
                )}
                <h1 className="text-2xl leading-tight font-bold tracking-tight">
                    {lesson.title}
                </h1>
                {lesson.summary && (
                    <p className="mt-1 text-muted-foreground">
                        {lesson.summary}
                    </p>
                )}
            </header>

            <article className="mt-6 space-y-6 rounded-2xl bg-card p-4 shadow-xs sm:p-6">
                {blocks.map((block) => (
                    <LessonBlock key={block.id} block={block} />
                ))}
                {blocks.length === 0 && (
                    <p className="text-center text-muted-foreground">
                        Lesson ini belum berisi materi.
                    </p>
                )}
            </article>

            <div ref={endRef} className="h-px" aria-hidden />

            <div
                className={cn(
                    'mt-6 flex items-center justify-center gap-2 text-sm font-medium transition-opacity duration-300',
                    done ? 'text-green-600 opacity-100' : 'opacity-0',
                )}
                aria-live="polite"
            >
                {done && !preview && (
                    <>
                        <CheckCircle2 className="size-5" /> Lesson selesai
                    </>
                )}
            </div>

            <nav className="mt-4 grid grid-cols-[auto_1fr] gap-3">
                {prev ? (
                    <Link
                        href={lessonRoute(prev.id)}
                        prefetch
                        aria-label={`Sebelumnya: ${prev.title}`}
                        className="flex h-14 w-14 items-center justify-center rounded-xl border bg-card"
                    >
                        <ChevronLeft className="size-5" />
                    </Link>
                ) : (
                    <span />
                )}
                <Link
                    href={next ? lessonRoute(next.id) : unitRoute(unit.id)}
                    prefetch
                    className="flex h-14 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-base font-semibold text-primary-foreground transition-transform active:scale-[0.98]"
                >
                    <span className="truncate">
                        {next ? `Lanjut: ${next.title}` : 'Kembali ke unit'}
                    </span>
                    <ArrowRight className="size-5 shrink-0" />
                </Link>
            </nav>
        </>
    );
}
