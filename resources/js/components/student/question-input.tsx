import { Check, Headphones, X } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { AnswerValue, Question } from '@/types';

type Props = {
    question: Question;
    value: AnswerValue;
    onChange: (value: AnswerValue) => void;
    disabled?: boolean;
};

/** Teks soal; untuk isian, ___ ditampilkan sebagai kotak kosong. */
export function QuestionPrompt({ question }: { question: Question }) {
    const parts = question.prompt.split(/_{3,}/);

    return (
        <p className="text-lg leading-relaxed font-semibold whitespace-pre-line">
            {parts.map((part, i) => (
                <span key={i}>
                    {part}
                    {i < parts.length - 1 && (
                        <span className="mx-1 inline-block w-16 border-b-2 border-primary align-baseline" />
                    )}
                </span>
            ))}
        </p>
    );
}

export function QuestionInput({ question, value, onChange, disabled }: Props) {
    const o = question.options ?? {};

    switch (question.type) {
        case 'listening':
        case 'multiple_choice':
            return (
                <div className="space-y-3">
                    {question.type === 'listening' && o.audio_url && (
                        <div className="rounded-xl border bg-muted/50 p-3">
                            <div className="mb-2 flex items-center gap-2 text-sm font-medium">
                                <Headphones className="size-4 text-primary" />
                                Dengarkan audio
                            </div>
                            <audio
                                controls
                                preload="metadata"
                                src={o.audio_url}
                                className="w-full"
                            />
                        </div>
                    )}
                    <div role="radiogroup" className="space-y-2">
                        {(o.choices ?? []).map((choice, i) => (
                            <ChoiceButton
                                key={i}
                                label={choice}
                                letter={String.fromCharCode(65 + i)}
                                selected={value === i}
                                disabled={disabled}
                                onClick={() => onChange(i)}
                            />
                        ))}
                    </div>
                </div>
            );

        case 'true_false':
            return (
                <div role="radiogroup" className="grid grid-cols-2 gap-3">
                    {[
                        { v: true, label: 'Benar', icon: Check },
                        { v: false, label: 'Salah', icon: X },
                    ].map(({ v, label, icon: Icon }) => (
                        <button
                            key={label}
                            type="button"
                            role="radio"
                            aria-checked={value === v}
                            disabled={disabled}
                            onClick={() => onChange(v)}
                            className={cn(
                                'flex h-20 flex-col items-center justify-center gap-1 rounded-xl border-2 bg-card text-base font-semibold transition-all active:scale-[0.97]',
                                value === v
                                    ? 'border-primary bg-primary/10 text-primary'
                                    : 'hover:border-primary/40',
                            )}
                        >
                            <Icon className="size-6" />
                            {label}
                        </button>
                    ))}
                </div>
            );

        case 'fill_blank':
            return (
                <input
                    type="text"
                    inputMode="text"
                    autoCapitalize="off"
                    autoCorrect="off"
                    spellCheck={false}
                    disabled={disabled}
                    value={typeof value === 'string' ? value : ''}
                    onChange={(e) => onChange(e.target.value)}
                    placeholder="Ketik jawabanmu"
                    className="h-14 w-full rounded-xl border-2 bg-card px-4 text-base outline-none focus:border-primary"
                />
            );

        case 'matching': {
            const map =
                value && typeof value === 'object'
                    ? (value as Record<string, string>)
                    : {};

            return (
                <div className="space-y-3">
                    {(o.left ?? []).map((left) => (
                        <label
                            key={left}
                            className="grid grid-cols-[1fr_1.2fr] items-center gap-3 rounded-xl border bg-card p-3"
                        >
                            <span className="font-medium">{left}</span>
                            <select
                                disabled={disabled}
                                value={map[left] ?? ''}
                                onChange={(e) =>
                                    onChange({ ...map, [left]: e.target.value })
                                }
                                className="h-12 w-full rounded-lg border-2 bg-background px-2 text-base outline-none focus:border-primary"
                            >
                                <option value="">Pilih…</option>
                                {(o.right ?? []).map((right) => (
                                    <option key={right} value={right}>
                                        {right}
                                    </option>
                                ))}
                            </select>
                        </label>
                    ))}
                </div>
            );
        }
    }
}

function ChoiceButton({
    label,
    letter,
    selected,
    disabled,
    onClick,
}: {
    label: string;
    letter: string;
    selected: boolean;
    disabled?: boolean;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            role="radio"
            aria-checked={selected}
            disabled={disabled}
            onClick={onClick}
            className={cn(
                'flex min-h-14 w-full items-center gap-3 rounded-xl border-2 bg-card px-4 py-3 text-left text-base transition-all active:scale-[0.99]',
                selected
                    ? 'border-primary bg-primary/10'
                    : 'hover:border-primary/40',
            )}
        >
            <span
                className={cn(
                    'flex size-8 shrink-0 items-center justify-center rounded-full border-2 text-sm font-semibold transition-colors',
                    selected
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'text-muted-foreground',
                )}
            >
                {letter}
            </span>
            {label}
        </button>
    );
}

/** Apakah soal sudah dijawab (untuk penanda & peringatan). */
export function isAnswered(question: Question, value: AnswerValue): boolean {
    if (value === null || value === undefined) return false;
    if (typeof value === 'string') return value.trim() !== '';
    if (typeof value === 'object') {
        const left = question.options?.left ?? [];
        return left.every((l) => (value as Record<string, string>)[l]);
    }
    return true;
}
