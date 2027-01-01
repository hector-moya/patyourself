import { Pause, Play } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

/**
 * The movement, shown: a short silent loop at the top of the exercise screen.
 *
 * It plays by itself unless the person has asked their device for less motion,
 * and can be stopped either way, because something moving beside the numbers
 * being typed is a distraction for some. A file that will not load takes the
 * whole box with it: the sets matter more than an empty frame.
 *
 * The backdrop is the animation's own pale grey, in both themes, so the frame
 * has no visible edge inside the card.
 */
export default function ExerciseAnimation({
    src,
    name,
}: {
    src: string;
    name: string;
}) {
    const videoRef = useRef<HTMLVideoElement>(null);
    const [isPlaying, setIsPlaying] = useState(false);
    const [isMissing, setIsMissing] = useState(false);

    useEffect(() => {
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            start(videoRef.current);
        }
    }, [src]);

    if (isMissing) {
        return null;
    }

    return (
        <div className="relative overflow-hidden rounded-xl border border-border bg-[#f1f3f5]">
            <video
                ref={videoRef}
                data-testid="exercise-animation"
                src={src}
                aria-label={`${name}, animation`}
                className="h-52 w-full object-contain"
                width={360}
                height={360}
                muted
                loop
                playsInline
                preload="auto"
                onPlay={() => setIsPlaying(true)}
                onPause={() => setIsPlaying(false)}
                onError={() => setIsMissing(true)}
            />
            <button
                type="button"
                aria-label={
                    isPlaying ? 'Pause the animation' : 'Play the animation'
                }
                onClick={() =>
                    isPlaying
                        ? videoRef.current?.pause()
                        : start(videoRef.current)
                }
                className="absolute right-1 bottom-1 flex size-11 items-center justify-center rounded-full text-[#3c3733] focus-visible:outline-2 focus-visible:outline-ring"
            >
                {isPlaying ? (
                    <Pause className="size-5" aria-hidden="true" />
                ) : (
                    <Play className="size-5" aria-hidden="true" />
                )}
            </button>
        </div>
    );
}

/** A browser may refuse to start it, on a phone saving power for one. Then it
 *  stays on its first frame with the play button showing, which is the truth. */
function start(video: HTMLVideoElement | null): void {
    // Older browsers answer with nothing rather than a promise.
    void video?.play()?.catch(() => {});
}
