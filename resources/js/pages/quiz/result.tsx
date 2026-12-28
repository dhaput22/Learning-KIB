import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, RotateCcw, XCircle } from 'lucide-react';
import { useEffect } from 'react';
import { QuestionPrompt } from '@/components/student/question-input';
import { QuizDownloads } from '@/components/student/quiz-downloads';
import { cn } from '@/lib/utils';
import { show as quizShow } from '@/routes/quiz';
import type { AnswerValue, BackLink, Question } from '@/types';

type ResultQuestion = Question & {
    given: AnswerValue;
    is_correct: boolean;
    correct_answer: {
        index?: number;
        value?: boolean;
        accepted?: string[];
        pairs?: { left: string; right: string }[];
    } | null;
    explanation: string | null;
};

type Props = {
    quiz: { id: number; title: string; passing_score: number };
    attempt: {
        id: number;
        score: number;
        passed: boolean;
        correct: number;
        total: number;
    };
    back: BackLink;
    questions: ResultQuestion[];
};

export default function QuizResult({ quiz, attempt, back, questions }: Props) {
    useEffect(() => {
        if (!attempt.passed) return;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches)
            return;
        // Dimuat hanya saat dibutuhkan supaya bundle tetap ringan.
        void import('canvas-confetti').then(({ default: confetti }) =>
            confetti({ particleCount: 90, spread: 70, origin: { y: 0.3 } }),
        );
    }, [attempt.id, attempt.passed]);

    return (
        <>
            <Head title={`Hasil ${quiz.title}`} />

            <Link
                href={back.href}
                className="-ml-2 inline-flex h-10 items-center gap-1 rounded-md px-2 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft className="size-4" /> {back.label}
            </Link>

            <section
                className={cn(
                    'mt-2 animate-in rounded-2xl p-6 text-center duration-300 zoom-in-95 fade-in',
                    attempt.passed
                        ? 'bg-green-50 dark:bg-green-500/10'
                        : 'bg-amber-50 dark:bg-amber-500/10',
                )}
            >
                <p className="text-sm text-muted-foreground">{quiz.title}</p>
                <p
                    className={cn(
                        'mt-2 text-6xl font-bold tabular-nums',
                        attempt.passed ? 'text-green-600' : 'text-amber-600',
                    )}
                >
                    {attempt.score}
                </p>
                <p className="mt-2 text-lg font-semibold">
                    {attempt.passed
                        ? 'Selamat, kamu lulus! 🎉'
                        : 'Belum lulus, coba lagi ya 💪'}
                </p>
                <p className="mt-1 text-sm text-muted-foreground">
                    {attempt.correct} dari {attempt.total} benar · nilai lulus{' '}
                    {quiz.passing_score}
                </p>

                <div className="mt-5 grid grid-cols-2 gap-3">
                    <Link
                        href={quizShow(quiz.id)}
                        className="flex h-12 items-center justify-center gap-2 rounded-xl border bg-background font-semibold"
                    >
                        <RotateCcw className="size-4" /> Ulangi
                    </Link>
                    <Link
                        href={back.href}
                        className="flex h-12 items-center justify-center rounded-xl bg-primary font-semibold text-primary-foreground"
                    >
                        Lanjut belajar
                    </Link>
                </div>
            </section>

            <div className="mt-4">
                <QuizDownloads quizId={quiz.id} withKey />
            </div>

            <h2 className="mt-8 mb-3 text-lg font-semibold">Pembahasan</h2>
            <ol className="space-y-4">
                {questions.map((q, i) => (
                    <li
                        key={q.id}
                        className={cn(
                            'rounded-xl border-l-4 bg-card p-4 shadow-xs',
                            q.is_correct
                                ? 'border-l-green-500'
                                : 'border-l-red-500',
                        )}
                    >
                        <div className="mb-2 flex items-center gap-2 text-sm font-medium">
                            {q.is_correct ? (
                                <CheckCircle2 className="size-4 text-green-600" />
                            ) : (
                                <XCircle className="size-4 text-red-600" />
                            )}
                            Soal {i + 1}
                        </div>
                        <QuestionPrompt question={q} />
                        <dl className="mt-3 space-y-1 text-sm">
                            <div className="flex gap-2">
                                <dt className="text-muted-foreground">
                                    Jawabanmu:
                                </dt>
                                <dd
                                    className={cn(
                                        'font-medium',
                                        q.is_correct
                                            ? 'text-green-700 dark:text-green-400'
                                            : 'text-red-700 dark:text-red-400',
                                    )}
                                >
                                    {formatAnswer(q, q.given)}
                                </dd>
                            </div>
                            {!q.is_correct && (
                                <div className="flex gap-2">
                                    <dt className="text-muted-foreground">
                                        Jawaban benar:
                                    </dt>
                                    <dd className="font-medium">
                                        {formatCorrect(q)}
                                    </dd>
                                </div>
                            )}
                        </dl>
                        {q.explanation && (
                            <p className="mt-3 rounded-lg bg-muted p-3 text-sm whitespace-pre-line">
                                💡 {q.explanation}
                            </p>
                        )}
                    </li>
                ))}
            </ol>
        </>
    );
}

function formatAnswer(q: ResultQuestion, given: AnswerValue): string {
    if (given === null || given === undefined || given === '') return '—';
    switch (q.type) {
        case 'multiple_choice':
        case 'listening':
            return q.options?.choices?.[Number(given)] ?? '—';
        case 'true_false':
            return given === true || given === 'true' || given === '1'
                ? 'Benar'
                : 'Salah';
        case 'matching':
            return Object.entries(given as Record<string, string>)
                .map(([l, r]) => `${l} → ${r || '—'}`)
                .join(', ');
        default:
            return typeof given === 'string' ? given : JSON.stringify(given);
    }
}

function formatCorrect(q: ResultQuestion): string {
    const a = q.correct_answer ?? {};
    switch (q.type) {
        case 'multiple_choice':
        case 'listening':
            return a.index !== undefined
                ? (q.options?.choices?.[a.index] ?? '—')
                : '—';
        case 'true_false':
            return a.value ? 'Benar' : 'Salah';
        case 'fill_blank':
            return (a.accepted ?? []).join(' / ');
        case 'matching':
            return (a.pairs ?? [])
                .map((p) => `${p.left} → ${p.right}`)
                .join(', ');
    }
}
