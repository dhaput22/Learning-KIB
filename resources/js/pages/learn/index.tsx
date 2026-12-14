import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, ChevronRight } from 'lucide-react';
import { ProgressBar } from '@/components/student/progress-bar';
import { EmptyCard } from '@/pages/dashboard';
import { unit as unitRoute } from '@/routes/learn';
import type { UnitSummary } from '@/types';

type Props = {
    level: { id: number; name: string; description: string | null } | null;
    units: UnitSummary[];
};

export default function LearnIndex({ level, units }: Props) {
    return (
        <>
            <Head title="Materi" />
            <p className="text-sm text-muted-foreground">
                {level ? `Level ${level.name}` : 'Materi'}
            </p>
            <h1 className="text-2xl font-bold tracking-tight">
                Materi belajar
            </h1>
            {level?.description && (
                <p className="mt-1 text-muted-foreground">
                    {level.description}
                </p>
            )}

            {!level ? (
                <EmptyCard
                    title="Level belum diatur"
                    text="Minta guru KIB mengatur level kamu."
                />
            ) : units.length === 0 ? (
                <EmptyCard
                    title="Belum ada materi"
                    text="Materi untuk level ini sedang disiapkan guru."
                />
            ) : (
                <ol className="mt-5 space-y-3">
                    {units.map((u, i) => {
                        const done =
                            u.lessons_total > 0 &&
                            u.lessons_done === u.lessons_total;

                        return (
                            <li
                                key={u.id}
                                className="animate-in fill-mode-both fade-in slide-in-from-bottom-1"
                                style={{ animationDelay: `${i * 40}ms` }}
                            >
                                <Link
                                    href={unitRoute(u.id)}
                                    prefetch
                                    className="flex items-center gap-4 rounded-xl border bg-card p-4 transition-colors hover:border-primary/40 active:scale-[0.99]"
                                >
                                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 font-semibold text-primary">
                                        {done ? (
                                            <CheckCircle2 className="size-5" />
                                        ) : (
                                            i + 1
                                        )}
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <p className="font-semibold">
                                            {u.title}
                                        </p>
                                        {u.description && (
                                            <p className="truncate text-sm text-muted-foreground">
                                                {u.description}
                                            </p>
                                        )}
                                        <div className="mt-2 flex items-center gap-2">
                                            <ProgressBar
                                                value={u.lessons_done}
                                                max={u.lessons_total}
                                            />
                                            <span className="shrink-0 text-xs text-muted-foreground">
                                                {u.lessons_done}/
                                                {u.lessons_total}
                                            </span>
                                        </div>
                                    </div>
                                    <ChevronRight className="size-5 shrink-0 text-muted-foreground" />
                                </Link>
                            </li>
                        );
                    })}
                </ol>
            )}
        </>
    );
}
