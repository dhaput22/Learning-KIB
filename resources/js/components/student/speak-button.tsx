import { Snail, Volume2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { speak, stopSpeaking } from '@/lib/speech';
import { cn } from '@/lib/utils';

type Props = {
    text: string;
    audioUrl?: string | null;
    slow?: boolean;
    className?: string;
};

export function SpeakButton({ text, audioUrl, slow, className }: Props) {
    const [playing, setPlaying] = useState(false);
    const playingRef = useRef(false);
    const update = (value: boolean) => {
        playingRef.current = value;
        setPlaying(value);
    };

    // Hentikan suara saat pindah halaman / kartu.
    useEffect(
        () => () => {
            if (playingRef.current) stopSpeaking();
        },
        [],
    );

    const Icon = slow ? Snail : Volume2;

    return (
        <button
            type="button"
            onClick={() => {
                if (playing) {
                    stopSpeaking();

                    return;
                }
                void speak(text, {
                    audioUrl,
                    slow,
                    onEnd: () => update(false),
                });
                update(true);
            }}
            aria-pressed={playing}
            aria-label={`${slow ? 'Dengarkan pelan' : 'Dengarkan'}: ${text}`}
            title={slow ? 'Dengarkan pelan' : 'Dengarkan'}
            className={cn(
                'flex size-11 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary transition-colors hover:bg-primary/20',
                playing &&
                    'bg-primary text-primary-foreground hover:bg-primary',
                className,
            )}
        >
            <Icon className={cn('size-5', playing && 'animate-pulse')} />
        </button>
    );
}
