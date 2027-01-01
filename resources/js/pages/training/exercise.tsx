import { Link } from '@inertiajs/react';
import { ChevronDown, ChevronLeft } from 'lucide-react';

import CoachLayout from '@/layouts/coach-layout';
import { formatOccasionDay } from '@/patyourself/occasion-date';
import ExerciseAnimation from '@/patyourself/training/exercise-animation';
import SetEntry, { useSetEntry } from '@/patyourself/training/set-entry';
import SetGrid from '@/patyourself/training/set-grid';
import { formatSession, nextExercise } from '@/patyourself/training/sets';
import type {
    RecordedSet,
    RoutineStop,
    SetNumbers,
} from '@/patyourself/training/sets';
import { show as showExercise } from '@/routes/training/exercise';
import { show as showProgression } from '@/routes/training/progression';
import { show as showSession } from '@/routes/training/session';

export interface ExerciseData {
    id: number;
    name: string;
    /** Null when this exercise was opened outside any routine row — the
     *  screen still renders, just with nothing to target and one more set
     *  always on offer. */
    target_sets: number | null;
    target_reps: number | null;
    /** The catalogue's own step-by-step instructions. Empty, never absent —
     *  a user-added exercise or one still missing a description imports as
     *  `[]`, not null. */
    instructions: string[];
    /** Where its animation is served from. Null for an exercise without one,
     *  which is most of them. */
    image_path: string | null;
}

export interface LastPerformanceData {
    /** ISO timestamp, already in the user's own timezone. */
    performed_at: string;
    sets: SetNumbers[];
}

export interface ExerciseProps {
    occurrence_id: number;
    action_title: string;
    /** Whether the occasion already has its outcome. Sets can still be put
     *  right after it; there is just nothing left to finish. */
    is_logged: boolean;
    /** The whole workout in order, this exercise included. */
    routine: RoutineStop[];
    exercise: ExerciseData;
    /** Already recorded against this occasion, in `set_number` order. */
    performed_sets: RecordedSet[];
    /** Null when there is no prior session for this exercise — absent from
     *  the screen entirely, not an empty or zeroed row. */
    last: LastPerformanceData | null;
}

/**
 * The exercise screen, built to be used one-handed between two sets: what to
 * lift, every set of it at a glance, and the one being entered under the thumb.
 *
 * Record, never prescribe. The target is the person's own note on the routine.
 * The numbers a set starts from are ones they lifted, last time or a minute
 * ago, put where they would otherwise retype them — see `plannedSets` — and
 * nothing is saved until they press. There is no suggested weight, no best, no
 * 1RM, no fraction of one and no trend called progress. See this file's own
 * tests for the line drawn around that.
 */
export default function ExerciseScreen({
    occurrence_id: occurrenceId,
    action_title: actionTitle,
    is_logged: isLogged,
    routine,
    exercise,
    performed_sets: performedSets,
    last,
}: ExerciseProps) {
    const entry = useSetEntry({
        occurrenceId,
        exerciseId: exercise.id,
        targetSets: exercise.target_sets,
        targetReps: exercise.target_reps,
        recorded: performedSets,
        last: last?.sets ?? [],
    });

    const place = routine.findIndex((stop) => stop.id === exercise.id);
    const next = nextExercise(routine, exercise.id);

    return (
        <CoachLayout
            title={actionTitle}
            headerLeading={
                <Link
                    href={showSession.url(occurrenceId)}
                    className="-ml-3 flex size-11 shrink-0 items-center justify-center rounded-md text-foreground"
                    aria-label="Back to session"
                >
                    <ChevronLeft className="size-6" aria-hidden="true" />
                </Link>
            }
            headerActions={
                place !== -1 && <Place index={place} total={routine.length} />
            }
            footer={
                <SetEntry
                    entry={entry}
                    whenDone={
                        <Link
                            href={
                                next === null
                                    ? showSession.url(occurrenceId)
                                    : showExercise.url({
                                          occurrence: occurrenceId,
                                          exercise: next.id,
                                      })
                            }
                            className="py-btn py-btn--primary py-btn--lg py-btn--full"
                        >
                            {next !== null
                                ? `Next: ${next.name}`
                                : isLogged
                                  ? 'Back to the exercises'
                                  : 'Finish workout'}
                        </Link>
                    }
                />
            }
        >
            <div className="flex flex-col gap-4">
                {exercise.image_path && (
                    <ExerciseAnimation
                        src={exercise.image_path}
                        name={exercise.name}
                    />
                )}

                <div className="flex flex-col gap-1">
                    <h2 className="font-display text-2xl leading-tight font-extrabold tracking-tight text-foreground">
                        {exercise.name}
                    </h2>
                    {exercise.target_sets !== null &&
                        exercise.target_reps !== null && (
                            <p
                                data-testid="exercise-target"
                                className="text-base text-foreground"
                            >
                                Target {exercise.target_sets} ×{' '}
                                {exercise.target_reps}
                            </p>
                        )}
                    {last && (
                        <p
                            data-testid="last-performance"
                            className="text-base text-muted-foreground"
                        >
                            Last time {formatSession(last.sets)} ·{' '}
                            <span className="whitespace-nowrap">
                                {formatOccasionDay(last.performed_at, {
                                    day: 'numeric',
                                    month: 'short',
                                })}
                            </span>
                        </p>
                    )}
                </div>

                <SetGrid entry={entry} />

                <div className="flex flex-col divide-y divide-border">
                    {exercise.instructions.length > 0 && (
                        <details className="group">
                            <summary className="flex min-h-12 cursor-pointer list-none items-center justify-between text-base text-foreground [&::-webkit-details-marker]:hidden">
                                How to do it
                                <ChevronDown
                                    className="size-5 text-muted-foreground group-open:rotate-180"
                                    aria-hidden="true"
                                />
                            </summary>
                            <ol
                                data-testid="exercise-instructions"
                                className="flex flex-col gap-2 pb-4 text-base text-muted-foreground"
                            >
                                {exercise.instructions.map((step, index) => (
                                    <li key={index}>{step}</li>
                                ))}
                            </ol>
                        </details>
                    )}
                    <Link
                        href={showProgression.url(exercise.id)}
                        className="flex min-h-12 items-center text-base text-foreground underline underline-offset-4"
                    >
                        Earlier sessions
                    </Link>
                </div>

                {exercise.image_path && <AnimationCredit />}
            </div>
        </CoachLayout>
    );
}

/** The licence asks for the name, a link to the terms, and a word on what was
 *  changed. */
function AnimationCredit() {
    return (
        <p className="text-xs text-muted-foreground">
            © 2026 Robin Jüngerich ·{' '}
            <a
                href="https://github.com/RobinJue/free-exercise-animations"
                className="underline underline-offset-2"
            >
                Exercise Animations
            </a>{' '}
            ·{' '}
            <a
                href="https://creativecommons.org/licenses/by/4.0/"
                className="underline underline-offset-2"
            >
                CC BY 4.0
            </a>{' '}
            · converted to video
        </p>
    );
}

/** Which exercise of the workout this is: a row of dots, and the words. */
function Place({ index, total }: { index: number; total: number }) {
    return (
        <span className="flex shrink-0 items-center gap-1.5">
            <span className="sr-only">
                Exercise {index + 1} of {total}
            </span>
            {Array.from({ length: total }, (_, dot) => (
                <span
                    key={dot}
                    aria-hidden="true"
                    className={
                        dot === index
                            ? 'size-2.5 rounded-full bg-primary'
                            : 'size-2 rounded-full bg-control'
                    }
                />
            ))}
        </span>
    );
}
