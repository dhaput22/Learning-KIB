import { Headphones } from 'lucide-react';
import { useState } from 'react';
import { PdfViewer } from '@/components/student/pdf-viewer';
import { QuizCard } from '@/components/student/quiz-card';
import { Vocabulary } from '@/components/student/vocabulary';
import type { LessonBlock as Block } from '@/types';

export function LessonBlock({ block }: { block: Block }) {
    switch (block.type) {
        case 'text':
            return (
                <div
                    className="lesson-content"
                    // HTML sudah disanitasi di server (LessonContent::sanitize).
                    dangerouslySetInnerHTML={{ __html: block.html }}
                />
            );

        case 'image':
            return (
                <figure>
                    <img
                        src={block.url}
                        alt={block.caption ?? ''}
                        loading="lazy"
                        decoding="async"
                        className="w-full rounded-xl border bg-muted"
                    />
                    {block.caption && (
                        <figcaption className="mt-2 text-center text-sm text-muted-foreground">
                            {block.caption}
                        </figcaption>
                    )}
                </figure>
            );

        case 'video':
            return (
                <figure>
                    <div className="aspect-video overflow-hidden rounded-xl border bg-black">
                        <iframe
                            src={block.embed_url}
                            title={block.caption ?? 'Video'}
                            loading="lazy"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowFullScreen
                            className="size-full"
                        />
                    </div>
                    {block.caption && (
                        <figcaption className="mt-2 text-center text-sm text-muted-foreground">
                            {block.caption}
                        </figcaption>
                    )}
                </figure>
            );

        case 'audio':
            return <AudioBlock block={block} />;

        case 'vocabulary':
            return <Vocabulary title={block.title} items={block.items} />;

        case 'pdf':
            return (
                <PdfViewer
                    url={block.url}
                    downloadUrl={block.download_url}
                    title={block.title}
                />
            );

        case 'quiz':
            return <QuizCard quiz={block.quiz} />;
    }
}

function AudioBlock({ block }: { block: Extract<Block, { type: 'audio' }> }) {
    const [showTranscript, setShowTranscript] = useState(false);

    return (
        <div className="rounded-xl border bg-card p-4">
            <div className="mb-3 flex items-center gap-2 font-medium">
                <Headphones className="size-5 text-primary" />
                {block.title ?? 'Dengarkan'}
            </div>
            <audio controls preload="none" src={block.url} className="w-full" />
            {block.transcript && (
                <>
                    <button
                        type="button"
                        onClick={() => setShowTranscript((v) => !v)}
                        className="mt-3 text-sm font-medium text-primary"
                        aria-expanded={showTranscript}
                    >
                        {showTranscript
                            ? 'Sembunyikan transkrip'
                            : 'Lihat transkrip'}
                    </button>
                    {showTranscript && (
                        <p className="mt-2 animate-in text-sm whitespace-pre-line text-muted-foreground fade-in">
                            {block.transcript}
                        </p>
                    )}
                </>
            )}
        </div>
    );
}
