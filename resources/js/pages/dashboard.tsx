import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BookOpenCheck,
    CheckCircle2,
    PartyPopper,
    Trophy,
} from 'lucide-react';
import { ProgressBar, percentOf } from '@/components/student/progress-bar';
import { cn } from '@/lib/utils';
import { lesson as lessonRoute, unit as unitRoute } from '@/routes/learn';
import { result as quizResult } from '@/routes/quiz';
import type { UnitSummary } from '@/types';

type Props = {
    level: { id: number; name: string } | null;
    next_lesson: { id: number; title: string; unit_title: string } | null;
    stats: { lessons_total: number; lessons_done: number };
    units: UnitSummary[];
    recent_quizzes: {
        id: number;
        quiz_id: number;
        title: string | null;
        score: number;
        passed: boolean;
    }[];
};

function greeting(): string {
    const h = new Date().getHours();
    if (h < 11) return 'Selamat pagi';
    if (h < 15) return 'Selamat siang';
    if (h < 18) return 'Selamat sore';
    return 'Selamat malam';
}

export default function Dashboard({
    level,
    next_lesson,
    stats,
    units,
    recent_quizzes,
}: Props) {
    const { auth } = usePage().props;
    const firstName = auth.user.name.split(' ')[0];
    const percent = percentOf(stats.lessons_done, stats.lessons_total);

    return (
        <>
            <Head title="Beranda" />

            <section className="animate-in duration-300 fade-in slide-in-from-bottom-2">
                <p className="text-sm text-muted-foreground">{greeting()},</p>
                <h1 className="text-2xl font-bold tracking-tight">
                    {firstName} 👋
                </h1>
            </section>

            {!level ? (
                <EmptyCard
                    title="Level belum diatur"
                    text="Minta guru KIB mengatur level kamu supaya materi bisa muncul di sini."
                />
            ) : (
                <>
                    {/* Kartu utama: lanjutkan belajar */}
                    <section className="mt-5 animate-in overflow-hidden rounded-2xl bg-primary p-5 text-primary-foreground shadow-lg shadow-primary/20 delay-75 duration-300 fill-mode-both fade-in slide-in-from-bottom-2">
                        <div className="flex items-center justify-between text-sm opacity-90">
                            <span>Level {level.name}</span>
                            <span>
                                {stats.lessons_done}/{stats.lessons_total}{' '}
                                lesson
                            </span>
                        </div>
                        <div className="mt-2 h-2 overflow-hidden rounded-full bg-white/25">
                            <div
                                className="h-full origin-left rounded-full bg-white transition-transform duration-500"
                                style={{
                                    transform: `scaleX(${percent / 100})`,
                                }}
                            />
                        </div>

                        {next_lesson ? (
                            <>
                                <p className="mt-5 text-sm opacity-90">
                                    {next_lesson.unit_title}
                                </p>
                                <p className="text-lg leading-snug font-semibold">
                                    {next_lesson.title}
                                </p>
                                <Link
                                    href={lessonRoute(next_lesson.id)}
                                    prefetch
                                    className="mt-4 flex h-14 w-full items-center justify-center gap-2 rounded-xl bg-white text-base font-semibold text-primary transition-transform active:scale-[0.98]"
                                >
                                    Lanjutkan belajar
                                    <ArrowRight className="size-5" />
                                </Link>
                            </>
                        ) : stats.lessons_total > 0 ? (
                            <div className="mt-5 flex items-center gap-3">
                                <PartyPopper className="size-8 shrink-0" />
                                <p className="font-semibold">
                                    Hebat! Semua lesson di level ini sudah
                                    selesai.
                                </p>
                            </div>
                        ) : (
                            <p className="mt-5 font-medium">
                                Materi untuk level ini sedang disiapkan guru.
                            </p>
                        )}
                    </section>

                    {/* Progres per unit */}
                    {units.length > 0 && (
                        <section className="mt-8">
                            <h2 className="mb-3 text-lg font-semibold">
                                Progres per unit
                            </h2>
                            <ul className="space-y-3">
                                {units.map((u, i) => (
                                    <li
                                        key={u.id}
                                        className="animate-in fill-mode-both fade-in slide-in-from-bottom-1"
                                        style={{
                                            animationDelay: `${i * 40}ms`,
                                        }}
                                    >
                                        <Link
                                            href={unitRoute(u.id)}
                                            prefetch
                                            className="block rounded-xl border bg-card p-4 transition-colors hover:border-primary/40 active:scale-[0.99]"
                                        >
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="font-medium">
                                                    {u.title}
                                                </span>
                                                {u.lessons_total > 0 &&
                                                u.lessons_done ===
                                                    u.lessons_total ? (
                                                    <CheckCircle2 className="size-5 shrink-0 text-green-600" />
                                                ) : (
                                                    <span className="shrink-0 text-sm text-muted-foreground">
                                                        {u.lessons_done}/
                                                        {u.lessons_total}
                                                    </span>
                                                )}
                                            </div>
                                            <ProgressBar
                                                className="mt-3"
                                                value={u.lessons_done}
                                                max={u.lessons_total}
                                            />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}

                    {/* Kuis terakhir */}
                    {recent_quizzes.length > 0 && (
                        <section className="mt-8">
                            <h2 className="mb-3 text-lg font-semibold">
                                Kuis terakhir
                            </h2>
                            <ul className="divide-y rounded-xl border bg-card">
                                {recent_quizzes.map((a) => (
                                    <li key={a.id}>
                                        <Link
                                            href={quizResult({
                                                quiz: a.quiz_id,
                                                attempt: a.id,
                                            })}
                                            className="flex items-center gap-3 p-4"
                                        >
                                            {a.passed ? (
                                                <Trophy className="size-5 shrink-0 text-amber-500" />
                                            ) : (
                                                <BookOpenCheck className="size-5 shrink-0 text-muted-foreground" />
                                            )}
                                            <span className="flex-1 truncate">
                                                {a.title}
                                            </span>
                                            <span
                                                className={cn(
                                                    'rounded-full px-2.5 py-0.5 text-sm font-semibold',
                                                    a.passed
                                                        ? 'bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-400'
                                                        : 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400',
                                                )}
                                            >
                                                {a.score}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                </>
            )}
        </>
    );
}

export function EmptyCard({ title, text }: { title: string; text: string }) {
    return (
        <div className="mt-5 rounded-2xl border border-dashed bg-card p-6 text-center">
            <p className="font-semibold">{title}</p>
            <p className="mt-1 text-sm text-muted-foreground">{text}</p>
        </div>
    );
}
