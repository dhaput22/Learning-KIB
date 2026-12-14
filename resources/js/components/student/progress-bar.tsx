import { cn } from '@/lib/utils';

export function percentOf(value: number, max: number): number {
    return max > 0 ? Math.round((value / max) * 100) : 0;
}

export function ProgressBar({
    value,
    max,
    className,
}: {
    value: number;
    max: number;
    className?: string;
}) {
    const percent = percentOf(value, max);

    return (
        <div
            role="progressbar"
            aria-valuemin={0}
            aria-valuemax={100}
            aria-valuenow={percent}
            className={cn(
                'h-2 w-full overflow-hidden rounded-full bg-muted',
                className,
            )}
        >
            <div
                className="h-full origin-left rounded-full bg-primary transition-transform duration-500 ease-out"
                style={{ transform: `scaleX(${percent / 100})` }}
            />
        </div>
    );
}
