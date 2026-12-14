import { Link } from '@inertiajs/react';
import { ClipboardCheck, Trophy } from 'lucide-react';
import { show as quizShow } from '@/routes/quiz';
import type { QuizSummary } from '@/types';

export function QuizCard({ quiz }: { quiz: QuizSummary }) {
    return (
        <Link
            href={quizShow(quiz.id)}
            prefetch
            className="flex items-center gap-4 rounded-xl border-2 border-primary/20 bg-primary/5 p-4 transition-colors hover:border-primary/50 active:scale-[0.99]"
        >
            <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground">
                {quiz.passed ? (
                    <Trophy className="size-5" />
                ) : (
                    <ClipboardCheck className="size-5" />
                )}
            </span>
            <div className="min-w-0 flex-1">
                <p className="font-semibold">{quiz.title}</p>
                <p className="text-sm text-muted-foreground">
                    {quiz.questions_count} soal
                    {quiz.best_score !== null &&
                        ` · nilai terbaik ${quiz.best_score}`}
                </p>
            </div>
            <span className="shrink-0 text-sm font-semibold text-primary">
                {quiz.best_score === null ? 'Mulai' : 'Ulangi'}
            </span>
        </Link>
    );
}
