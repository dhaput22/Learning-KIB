import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, Circle, EyeOff } from 'lucide-react';
import { QuizCard } from '@/components/student/quiz-card';
import { ProgressBar } from '@/components/student/progress-bar';
import { index as learnIndex, lesson as lessonRoute } from '@/routes/learn';
import type { QuizSummary } from '@/types';

type Props = {
    unit: {
        id: number;
        title: string;
        description: string | null;
        level: string | null;
    };
    lessons: {
        id: number;
        title: string;
        summary: string | null;
        done: boolean;
        is_published: boolean;
    }[];
    quizzes: QuizSummary[];
};

export default function UnitPage({ unit, lessons, quizzes }: Props) {
    const done = lessons.filter((l) => l.done).length;

    return (
        <>
            <Head title={unit.title} />
            <Link
                href={learnIndex()}
                className="-ml-2 inline-flex h-10 items-center gap-1 rounded-md px-2 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft className="size-4" /> Semua unit
            </Link>

            <h1 className="mt-1 text-2xl font-bold tracking-tight">
                {unit.title}
            </h1>
            {unit.description && (
                <p className="mt-1 text-muted-foreground">{unit.description}</p>
            )}
            <div className="mt-3 flex items-center gap-3">
                <ProgressBar value={done} max={lessons.length} />
                <span className="shrink-0 text-sm text-muted-foreground">
                    {done}/{lessons.length} selesai
                </span>
            </div>

            <ol className="mt-6 space-y-2">
                {lessons.map((l, i) => (
                    <li
                        key={l.id}
                        className="animate-in fill-mode-both fade-in slide-in-from-bottom-1"
                        style={{ animationDelay: `${i * 30}ms` }}
                    >
                        <Link
                            href={lessonRoute(l.id)}
                            prefetch
                            className="flex items-start gap-3 rounded-xl border bg-card p-4 transition-colors hover:border-primary/40 active:scale-[0.99]"
                        >
                            {l.done ? (
                                <CheckCircle2 className="mt-0.5 size-5 shrink-0 text-green-600" />
                            ) : (
                                <Circle className="mt-0.5 size-5 shrink-0 text-muted-foreground/60" />
                            )}
                            <div className="min-w-0 flex-1">
                                <p className="font-medium">
                                    {i + 1}. {l.title}
                                </p>
                                {l.summary && (
                                    <p className="mt-0.5 line-clamp-2 text-sm text-muted-foreground">
                                        {l.summary}
                                    </p>
                                )}
                            </div>
                            {!l.is_published && (
                                <span className="inline-flex shrink-0 items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
                                    <EyeOff className="size-3" /> Draf
                                </span>
                            )}
                        </Link>
                    </li>
                ))}
                {lessons.length === 0 && (
                    <p className="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                        Belum ada lesson di unit ini.
                    </p>
                )}
            </ol>

            {quizzes.length > 0 && (
                <section className="mt-8">
                    <h2 className="mb-3 text-lg font-semibold">Kuis unit</h2>
                    <div className="space-y-3">
                        {quizzes.map((q) => (
                            <QuizCard key={q.id} quiz={q} />
                        ))}
                    </div>
                </section>
            )}
        </>
    );
}
