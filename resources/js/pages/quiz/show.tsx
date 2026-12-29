import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, ChevronLeft, ChevronRight, Clock, Eye } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import {
    QuestionInput,
    QuestionPrompt,
    isAnswered,
} from '@/components/student/question-input';
import { QuizDownloads } from '@/components/student/quiz-downloads';
import { ProgressBar } from '@/components/student/progress-bar';
import { cn } from '@/lib/utils';
import { submit as submitRoute } from '@/routes/quiz';
import type { AnswerValue, BackLink, Question, QuizSummary } from '@/types';

type Props = {
    quiz: QuizSummary & { time_limit: number | null };
    back: BackLink;
    questions: Question[];
    can_download_key: boolean;
    preview: boolean;
    started_at: string;
    time_left: number | null;
};

export default function QuizShow({
    quiz,
    back,
    questions,
    can_download_key,
    preview,
    started_at,
    time_left,
}: Props) {
    const [index, setIndex] = useState(0);
    const [answers, setAnswers] = useState<Record<number, AnswerValue>>({});
    const [submitting, setSubmitting] = useState(false);
    const submittedRef = useRef(false);

    const question = questions[index];
    const isLast = index === questions.length - 1;
    const answeredCount = questions.filter((q) =>
        isAnswered(q, answers[q.id] ?? null),
    ).length;

    const submit = useCallback(() => {
        if (preview || submittedRef.current) return;
        submittedRef.current = true;
        setSubmitting(true);
        router.post(
            submitRoute.url(quiz.id),
            { answers },
            {
                onFinish: () => {
                    submittedRef.current = false;
                    setSubmitting(false);
                },
            },
        );
    }, [answers, preview, quiz.id]);

    const remaining = useCountdown(
        `${quiz.id}|${started_at}`,
        time_left,
        submit,
    );

    const confirmSubmit = () => {
        const left = questions.length - answeredCount;
        if (
            left > 0 &&
            !window.confirm(
                `Masih ada ${left} soal yang belum dijawab. Kirim sekarang?`,
            )
        ) {
            return;
        }
        submit();
    };

    if (!question) {
        return (
            <>
                <Head title={quiz.title} />
                <p className="rounded-xl border border-dashed p-6 text-center text-muted-foreground">
                    Kuis ini belum berisi soal.
                </p>
            </>
        );
    }

    return (
        <>
            <Head title={quiz.title} />

            {preview && (
                <div className="mb-4 flex items-center gap-2 rounded-lg bg-amber-100 px-3 py-2 text-sm text-amber-900 dark:bg-amber-500/15 dark:text-amber-200">
                    <Eye className="size-4 shrink-0" />
                    Mode pratinjau guru — jawaban tidak bisa dikirim.
                </div>
            )}

            <div className="flex items-center justify-between gap-3">
                <Link
                    href={back.href}
                    className="-ml-2 inline-flex h-10 min-w-0 items-center gap-1 rounded-md px-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4 shrink-0" />
                    <span className="truncate">{back.label}</span>
                </Link>
                {remaining !== null && (
                    <span
                        className={cn(
                            'inline-flex shrink-0 items-center gap-1 rounded-full bg-muted px-3 py-1 text-sm font-semibold tabular-nums',
                            remaining <= 60 &&
                                'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400',
                        )}
                        aria-live="polite"
                    >
                        <Clock className="size-4" />
                        {formatTime(remaining)}
                    </span>
                )}
            </div>

            <h1 className="mt-1 text-xl font-bold tracking-tight">
                {quiz.title}
            </h1>

            <div className="mt-3 flex items-center gap-3">
                <ProgressBar value={index + 1} max={questions.length} />
                <span className="shrink-0 text-sm text-muted-foreground tabular-nums">
                    {index + 1}/{questions.length}
                </span>
            </div>

            <section
                key={question.id}
                className="mt-6 animate-in space-y-5 duration-200 fade-in slide-in-from-right-2"
            >
                <QuestionPrompt question={question} />
                <QuestionInput
                    question={question}
                    value={answers[question.id] ?? null}
                    onChange={(v) =>
                        setAnswers((a) => ({ ...a, [question.id]: v }))
                    }
                    disabled={submitting}
                />
            </section>

            {/* Penanda nomor soal */}
            <div className="mt-8 flex flex-wrap gap-2" aria-label="Nomor soal">
                {questions.map((q, i) => (
                    <button
                        key={q.id}
                        type="button"
                        onClick={() => setIndex(i)}
                        aria-current={i === index ? 'step' : undefined}
                        className={cn(
                            'size-10 rounded-lg border text-sm font-medium transition-colors',
                            isAnswered(q, answers[q.id] ?? null) &&
                                'border-primary/30 bg-primary/10 text-primary',
                            i === index &&
                                'border-primary bg-primary text-primary-foreground',
                        )}
                    >
                        {i + 1}
                    </button>
                ))}
            </div>

            <nav className="mt-6 grid grid-cols-[auto_1fr] gap-3">
                <button
                    type="button"
                    onClick={() => setIndex((i) => Math.max(0, i - 1))}
                    disabled={index === 0}
                    aria-label="Soal sebelumnya"
                    className="flex size-14 items-center justify-center rounded-xl border bg-card disabled:opacity-40"
                >
                    <ChevronLeft className="size-5" />
                </button>
                {isLast ? (
                    <button
                        type="button"
                        onClick={confirmSubmit}
                        disabled={preview || submitting}
                        className="h-14 rounded-xl bg-primary text-base font-semibold text-primary-foreground transition-transform active:scale-[0.98] disabled:opacity-50"
                    >
                        {submitting ? 'Mengirim…' : 'Kirim jawaban'}
                    </button>
                ) : (
                    <button
                        type="button"
                        onClick={() => setIndex((i) => i + 1)}
                        className="flex h-14 items-center justify-center gap-2 rounded-xl bg-primary text-base font-semibold text-primary-foreground transition-transform active:scale-[0.98]"
                    >
                        Soal berikutnya <ChevronRight className="size-5" />
                    </button>
                )}
            </nav>

            <div className="mt-8 border-t pt-5">
                <QuizDownloads quizId={quiz.id} withKey={can_download_key} />
            </div>
        </>
    );
}

function formatTime(seconds: number): string {
    const m = Math.floor(seconds / 60);
    const s = seconds % 60;
    return `${m}:${String(s).padStart(2, '0')}`;
}

// Batas akhir per percobaan, menurut jam perangkat ini. Disimpan di luar komponen supaya
// tombol Kembali di browser (props lama dari riwayat) tidak mengulang hitungan waktu.
const deadlines = new Map<string, number>();

function deadlineFor(attempt: string, secondsLeft: number): number {
    const deadline = deadlines.get(attempt) ?? Date.now() + secondsLeft * 1000;
    deadlines.set(attempt, deadline);
    return deadline;
}

/** Hitung mundur; kirim otomatis saat waktu habis. */
function useCountdown(
    attempt: string,
    secondsLeft: number | null,
    onExpire: () => void,
): number | null {
    const [deadline] = useState(() =>
        secondsLeft === null ? null : deadlineFor(attempt, secondsLeft),
    );
    const [remaining, setRemaining] = useState<number | null>(() =>
        deadline
            ? Math.max(0, Math.round((deadline - Date.now()) / 1000))
            : null,
    );
    const expireRef = useRef(onExpire);
    expireRef.current = onExpire;

    useEffect(() => {
        if (!deadline) return;
        const id = window.setInterval(() => {
            const left = Math.max(
                0,
                Math.round((deadline - Date.now()) / 1000),
            );
            setRemaining(left);
            if (left === 0) {
                window.clearInterval(id);
                expireRef.current();
            }
        }, 1000);
        return () => window.clearInterval(id);
    }, [deadline]);

    return remaining;
}
