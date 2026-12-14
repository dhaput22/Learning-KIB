import { Download, ExternalLink, FileText, Loader2 } from 'lucide-react';
import type {
    PDFDocumentLoadingTask,
    PDFDocumentProxy,
    RenderTask,
} from 'pdfjs-dist/legacy/build/pdf.mjs';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';

type PdfLib = typeof import('pdfjs-dist/legacy/build/pdf.mjs');

let pdfLibPromise: Promise<PdfLib> | null = null;

/**
 * PDF.js (~500 KB + worker) hanya dimuat saat ada blok PDF di layar.
 * Build "legacy" dipakai supaya tetap jalan di HP Android yang browsernya lebih lama.
 */
function loadPdfLib(): Promise<PdfLib> {
    pdfLibPromise ??= Promise.all([
        import('pdfjs-dist/legacy/build/pdf.mjs'),
        import('pdfjs-dist/legacy/build/pdf.worker.min.mjs?url'),
    ])
        .then(([lib, worker]) => {
            lib.GlobalWorkerOptions.workerSrc = worker.default;

            return lib;
        })
        .catch((error: unknown) => {
            pdfLibPromise = null;
            throw error;
        });

    return pdfLibPromise;
}

/** Jalankan callback sekali saat elemen mendekati layar. */
function useNearViewport<T extends Element>(margin: string) {
    const ref = useRef<T>(null);
    const [near, setNear] = useState(false);

    useEffect(() => {
        const el = ref.current;

        if (!el) {
            return;
        }

        const observer = new IntersectionObserver(
            ([entry]) => setNear(entry.isIntersecting),
            { rootMargin: margin },
        );
        observer.observe(el);

        return () => observer.disconnect();
    }, [margin]);

    return [ref, near] as const;
}

type Status = 'idle' | 'loading' | 'ready' | 'error';

export function PdfViewer({
    url,
    downloadUrl,
    title,
}: {
    url: string;
    downloadUrl: string;
    title: string;
}) {
    const [rootRef, near] = useNearViewport<HTMLDivElement>('600px 0px');
    const pagesRef = useRef<HTMLDivElement>(null);
    const [shouldLoad, setShouldLoad] = useState(false);
    const [status, setStatus] = useState<Status>('idle');
    const [doc, setDoc] = useState<PDFDocumentProxy | null>(null);
    const [ratio, setRatio] = useState(1.414); // A4 sampai halaman pertama terbaca
    const [width, setWidth] = useState(0);

    if (near && !shouldLoad) {
        setShouldLoad(true);
    }

    useEffect(() => {
        if (!shouldLoad) {
            return;
        }

        let cancelled = false;
        let task: PDFDocumentLoadingTask | null = null;
        setStatus('loading');

        loadPdfLib()
            .then(async (lib) => {
                if (cancelled) {
                    return;
                }

                task = lib.getDocument({
                    url,
                    withCredentials: true,
                });
                const pdf = await task.promise;
                const first = await pdf.getPage(1);
                const viewport = first.getViewport({ scale: 1 });

                if (!cancelled) {
                    setRatio(viewport.height / viewport.width);
                    setDoc(pdf);
                    setStatus('ready');
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setStatus('error');
                }
            });

        return () => {
            cancelled = true;
            void task?.destroy();
        };
    }, [shouldLoad, url]);

    // Lebar halaman mengikuti lebar kolom (ikut berubah saat HP diputar).
    useEffect(() => {
        const el = pagesRef.current;

        if (!el) {
            return;
        }

        const observer = new ResizeObserver(([entry]) => {
            setWidth(Math.floor(entry.contentRect.width));
        });
        observer.observe(el);

        return () => observer.disconnect();
    }, [status]);

    const pageCount = doc?.numPages ?? 0;

    return (
        <div
            ref={rootRef}
            className="overflow-hidden rounded-xl border bg-card"
        >
            <div className="flex items-center gap-3 border-b p-3">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-600 dark:bg-red-500/15">
                    <FileText className="size-5" />
                </span>
                <div className="min-w-0 flex-1">
                    <p className="truncate font-medium">{title}</p>
                    <p className="text-xs text-muted-foreground">
                        {pageCount > 0 ? `PDF · ${pageCount} halaman` : 'PDF'}
                    </p>
                </div>
                <Button asChild variant="ghost" size="icon" className="size-10">
                    <a
                        href={url}
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Buka PDF di tab baru"
                        title="Buka di tab baru"
                    >
                        <ExternalLink />
                    </a>
                </Button>
                <Button
                    asChild
                    variant="outline"
                    size="icon"
                    className="size-10"
                >
                    <a
                        href={downloadUrl}
                        aria-label="Unduh PDF"
                        title="Unduh PDF"
                    >
                        <Download />
                    </a>
                </Button>
            </div>

            {status === 'error' ? (
                <div className="space-y-3 p-6 text-center">
                    <p className="text-sm text-muted-foreground">
                        PDF tidak bisa ditampilkan di sini. Coba buka di tab
                        baru atau unduh file-nya.
                    </p>
                    <Button asChild variant="outline">
                        <a href={url} target="_blank" rel="noopener noreferrer">
                            <ExternalLink />
                            Buka PDF
                        </a>
                    </Button>
                </div>
            ) : status === 'ready' && doc ? (
                <div
                    ref={pagesRef}
                    className="space-y-2 bg-muted/60 p-2 sm:space-y-3 sm:p-3"
                >
                    {width > 0 &&
                        Array.from({ length: pageCount }, (_, i) => (
                            <PdfPage
                                key={i + 1}
                                doc={doc}
                                pageNumber={i + 1}
                                pageCount={pageCount}
                                width={width}
                                ratio={ratio}
                            />
                        ))}
                </div>
            ) : (
                <div className="flex aspect-[3/4] max-h-96 w-full items-center justify-center gap-2 bg-muted/60 text-sm text-muted-foreground">
                    <Loader2 className="size-4 animate-spin motion-reduce:animate-none" />
                    Memuat PDF…
                </div>
            )}
        </div>
    );
}

/**
 * Satu halaman PDF di <canvas>. Halaman hanya digambar saat dekat layar,
 * dan canvas dikosongkan lagi saat jauh supaya memori HP tidak penuh.
 */
function PdfPage({
    doc,
    pageNumber,
    pageCount,
    width,
    ratio,
}: {
    doc: PDFDocumentProxy;
    pageNumber: number;
    pageCount: number;
    width: number;
    ratio: number;
}) {
    const [wrapRef, near] = useNearViewport<HTMLDivElement>('1200px 0px');
    const canvasRef = useRef<HTMLCanvasElement>(null);
    const [height, setHeight] = useState(Math.round(width * ratio));

    useEffect(() => {
        const canvas = canvasRef.current;

        if (!near || !canvas) {
            return;
        }

        let cancelled = false;
        let task: RenderTask | null = null;

        doc.getPage(pageNumber)
            .then((page) => {
                if (cancelled) {
                    return;
                }

                const base = page.getViewport({ scale: 1 });
                const scale = width / base.width;
                const dpr = Math.min(window.devicePixelRatio || 1, 2);
                const viewport = page.getViewport({ scale: scale * dpr });

                canvas.width = Math.floor(viewport.width);
                canvas.height = Math.floor(viewport.height);
                setHeight(Math.round(base.height * scale));

                task = page.render({ canvas, viewport });

                return task.promise;
            })
            .catch(() => {
                // Dibatalkan (halaman keluar layar) atau gagal digambar: biarkan kosong.
            });

        return () => {
            cancelled = true;
            task?.cancel();
            // Lepas memori canvas saat halaman jauh dari layar.
            canvas.width = 0;
            canvas.height = 0;
        };
    }, [near, doc, pageNumber, width]);

    return (
        <div
            ref={wrapRef}
            className="relative overflow-hidden rounded-md bg-white shadow-sm"
            style={{ height }}
        >
            <canvas
                ref={canvasRef}
                role="img"
                aria-label={`Halaman ${pageNumber} dari ${pageCount}`}
                className="block h-full w-full"
            />
            <span className="absolute right-2 bottom-2 rounded-full bg-black/55 px-2 py-0.5 text-[11px] font-medium text-white tabular-nums">
                {pageNumber}/{pageCount}
            </span>
        </div>
    );
}
