/**
 * The plain rules about sets that the workout screens share: what a set holds,
 * what the next one starts from, and how a session of them reads on one line.
 */

export interface SetNumbers {
    reps: number;
    /** Kilograms, or null for body weight — never zero. Zero is a weight;
     *  null is "not applicable", and the two must render differently. */
    weight: number | null;
}

/** A set already recorded against this occasion. */
export interface RecordedSet extends SetNumbers {
    id: number;
}

/** What a set starts out showing. Null reps are a blank field: there was
 *  nothing to start from, and a number nobody lifted is not offered. */
export interface StartingNumbers {
    reps: number | null;
    weight: number | null;
}

/** One exercise of the workout, as the exercise screen is told about it. */
export interface RoutineStop {
    id: number;
    name: string;
    target_sets: number;
    performed_count: number;
}

/**
 * What every set of this exercise shows: the recorded ones as they were saved,
 * then what each one still to do starts from.
 *
 * A set starts from the same set last time, because people climb or come down
 * in weight across a session and the third set is best described by the last
 * third set. Where the weight did not change between two sets last time, it
 * follows the set just done today instead, so moving the whole session to a
 * different plate is one edit and not three. Past the end of last time, a set
 * repeats the one before it.
 *
 * Every number here is one the person lifted, unchanged. Nothing is added to
 * it, and nothing is saved until they say so: this is their own record shown
 * where they would otherwise retype it, not a weight to aim for.
 */
export function plannedSets({
    count,
    recorded,
    last,
}: {
    count: number;
    recorded: StartingNumbers[];
    last: SetNumbers[];
}): StartingNumbers[] {
    const sets: StartingNumbers[] = recorded.map(({ weight, reps }) => ({
        weight,
        reps,
    }));

    for (let index = sets.length; index < count; index += 1) {
        const before = sets[index - 1];
        const sameSetLastTime = last[index];

        if (sameSetLastTime === undefined) {
            sets.push(before ? { ...before } : { weight: null, reps: null });
            continue;
        }

        const heldSteady =
            before !== undefined &&
            last[index - 1]?.weight === sameSetLastTime.weight;

        sets.push({
            weight: heldSteady ? before.weight : sameSetLastTime.weight,
            reps: sameSetLastTime.reps,
        });
    }

    return sets;
}

/**
 * The next exercise with sets left: down the routine from this one, then round
 * to any that were skipped. Null when there is none, which is when the workout
 * is ready for its outcome.
 */
export function nextExercise(
    routine: RoutineStop[],
    currentId: number,
): RoutineStop | null {
    const here = routine.findIndex((stop) => stop.id === currentId);
    const ahead = [...routine.slice(here + 1), ...routine.slice(0, here + 1)];

    return (
        ahead.find(
            (stop) =>
                stop.id !== currentId &&
                stop.performed_count < stop.target_sets,
        ) ?? null
    );
}

/**
 * "60kg · 10 / 10 / 8" when every set carried the same weight, and
 * "60kg × 10 / 60kg × 10 / 65kg × 8" when they did not. A session of 60/60/65
 * is not a session at 60, so a mixed one is spelled out rather than collapsed.
 *
 * A null weight is body weight — "not applicable" — and contributes bare reps
 * in either form. It is never rendered as `0kg`: zero is a weight, and a
 * reader cannot tell the two apart.
 */
export function formatSession(sets: SetNumbers[]): string {
    if (sets.length === 0) {
        return '';
    }

    const distinctWeights = new Set(sets.map((set) => set.weight));

    if (distinctWeights.size === 1) {
        const weight = sets[0].weight;
        const reps = sets.map((set) => set.reps).join(' / ');

        return weight === null ? reps : `${weight}kg · ${reps}`;
    }

    return sets
        .map((set) =>
            set.weight === null
                ? `${set.reps}`
                : `${set.weight}kg × ${set.reps}`,
        )
        .join(' / ');
}
