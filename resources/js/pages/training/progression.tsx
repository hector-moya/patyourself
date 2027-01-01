import { router } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';

import CoachLayout from '@/layouts/coach-layout';
import { BottomNav } from '@/patyourself/bottom-nav';
import { formatOccasionDay } from '@/patyourself/occasion-date';
import { OwnExerciseSettings } from '@/patyourself/training/own-exercise';
import { formatSession } from '@/patyourself/training/sets';
import { index as loops } from '@/routes/loops';

export interface ProgressionSet {
    reps: number;
    /** Kilograms, or null for body weight — never zero. Zero is a weight;
     *  null is "not applicable", and the two must render differently. */
    weight: number | null;
}

export interface ProgressionSession {
    occurrence_id: number;
    /** ISO timestamp, already in the user's own timezone. */
    performed_at: string;
    sets: ProgressionSet[];
}

export interface ProgressionProps {
    exercise: {
        id: number;
        name: string;
        equipment: string | null;
        /** Added by this person, so theirs to correct. */
        is_own: boolean;
        /** Theirs, and on no routine and in no session. */
        can_delete: boolean;
    };
    /** What the edit form offers. Empty unless the exercise is their own. */
    equipment_options: string[];
    /** Newest first. Empty, never absent, when nothing has been recorded. */
    sessions: ProgressionSession[];
}

/**
 * What was lifted on one exercise, newest first.
 *
 * Record, never prescribe — and this is the screen where that is hardest to
 * hold, so it is stated hardest here. There is no chart: there is nothing to
 * chart until there is history, and a sparkline over three sessions is
 * decoration. There is no record detection, no estimated 1RM, no volume
 * total, no fraction of one, and no trend named. Every number on this screen
 * is one the user recorded, shown back to them unchanged.
 *
 * There are two ways in — the exercise screen mid-workout, and a routine row on
 * the loop's own record — with nothing in the payload saying which, so Back
 * goes back rather than to a fixed page. Opened on its own there is nothing to
 * go back to, and it goes to the loops. The tab bar is the way off it as well.
 */
export default function ProgressionScreen({
    exercise,
    equipment_options,
    sessions,
}: ProgressionProps) {
    return (
        <CoachLayout
            title={exercise.name}
            headerLeading={
                <button
                    type="button"
                    aria-label="Back"
                    onClick={goBack}
                    className="-ml-3 flex size-11 shrink-0 items-center justify-center rounded-md text-foreground"
                >
                    <ChevronLeft className="size-6" aria-hidden="true" />
                </button>
            }
            bottomNav={<BottomNav />}
        >
            <div className="flex flex-col gap-6">
                <p className="text-sm text-foreground">{exercise.name}</p>

                {sessions.length === 0 ? (
                    <p
                        data-testid="progression-empty"
                        className="text-sm text-muted-foreground"
                    >
                        Nothing recorded on this one yet.
                    </p>
                ) : (
                    <ol
                        data-testid="progression-list"
                        className="flex flex-col divide-y divide-border"
                    >
                        {sessions.map((session) => (
                            <li
                                key={session.occurrence_id}
                                data-testid={`progression-row-${session.occurrence_id}`}
                                className="flex items-baseline justify-between gap-3 py-2"
                            >
                                <span className="min-w-0 font-mono text-sm text-foreground">
                                    {formatSession(session.sets)}
                                </span>
                                <span className="shrink-0 font-mono text-xs text-muted-foreground">
                                    {formatOccasionDay(session.performed_at, {
                                        day: 'numeric',
                                        month: 'short',
                                    })}
                                </span>
                            </li>
                        ))}
                    </ol>
                )}

                {exercise.is_own && (
                    <OwnExerciseSettings
                        exercise={exercise}
                        options={equipment_options}
                    />
                )}
            </div>
        </CoachLayout>
    );
}

function goBack(): void {
    if (window.history.length > 1) {
        window.history.back();

        return;
    }

    router.visit(loops.url());
}
