import { Download } from 'lucide-react';
import { download } from '@/routes/quiz';

const linkClass =
    'flex min-h-12 items-center justify-center gap-2 rounded-xl border bg-background px-3 py-2 text-center text-sm font-semibold';

/** Tautan unduh PDF. Kunci & pembahasan hanya setelah kuis dikerjakan. */
export function QuizDownloads({
    quizId,
    withKey,
}: {
    quizId: number;
    withKey: boolean;
}) {
    return (
        <div className="grid gap-3 sm:grid-cols-2">
            <a
                href={download.url({ quiz: quizId, kind: 'soal' })}
                download
                className={linkClass}
            >
                <Download className="size-4 shrink-0" /> Unduh soal (PDF)
            </a>
            {withKey ? (
                <a
                    href={download.url({ quiz: quizId, kind: 'kunci' })}
                    download
                    className={linkClass}
                >
                    <Download className="size-4 shrink-0" /> Unduh kunci &
                    pembahasan (PDF)
                </a>
            ) : (
                <p className="self-center text-sm text-muted-foreground">
                    Kunci jawaban & pembahasan bisa diunduh setelah kamu
                    mengerjakan kuis.
                </p>
            )}
        </div>
    );
}
