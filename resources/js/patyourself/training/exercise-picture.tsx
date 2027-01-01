import { useState } from 'react';
import type { ReactNode } from 'react';

import ExerciseAnimation from './exercise-animation';

/**
 * The movement at the top of the exercise screen: a looping video where there
 * is one, and otherwise a drawing of its start and its end.
 *
 * Which of the two it is, and so whose work it is, follows from the file.
 */
export default function ExercisePicture({
    src,
    name,
}: {
    src: string;
    name: string;
}) {
    return isAnimation(src) ? (
        <ExerciseAnimation src={src} name={name} />
    ) : (
        <ExerciseDrawing src={src} name={name} />
    );
}

/** On the animations' backdrop in both themes, because the lines are black. */
function ExerciseDrawing({ src, name }: { src: string; name: string }) {
    const [isMissing, setIsMissing] = useState(false);

    if (isMissing) {
        return null;
    }

    return (
        <img
            src={src}
            alt={`${name}, start and end of the movement`}
            className="h-52 w-full rounded-xl border border-border bg-[#f1f3f5] object-contain"
            width={1074}
            height={624}
            onError={() => setIsMissing(true)}
        />
    );
}

/** Both licences ask for the name, a link to the terms, and a word on what was
 *  changed. */
export function PictureCredit({ src }: { src: string }) {
    return (
        <p className="text-xs text-muted-foreground">
            {isAnimation(src) ? (
                <>
                    © 2026 Robin Jüngerich ·{' '}
                    <CreditLink href="https://github.com/RobinJue/free-exercise-animations">
                        Exercise Animations
                    </CreditLink>{' '}
                    ·{' '}
                    <CreditLink href="https://creativecommons.org/licenses/by/4.0/">
                        CC BY 4.0
                    </CreditLink>{' '}
                    · converted to video
                </>
            ) : (
                <>
                    Drawings by Everkinetic ·{' '}
                    <CreditLink href="https://github.com/chaosbastler/opentraining-exercises">
                        opentraining-exercises
                    </CreditLink>{' '}
                    ·{' '}
                    <CreditLink href="https://creativecommons.org/licenses/by-sa/3.0/">
                        CC BY-SA 3.0
                    </CreditLink>{' '}
                    · two joined into one
                </>
            )}
        </p>
    );
}

function CreditLink({ href, children }: { href: string; children: ReactNode }) {
    return (
        <a href={href} className="underline underline-offset-2">
            {children}
        </a>
    );
}

function isAnimation(src: string): boolean {
    return src.endsWith('.mp4');
}
