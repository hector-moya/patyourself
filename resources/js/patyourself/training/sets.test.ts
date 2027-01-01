import { describe, expect, it } from 'vitest';

import { nextExercise, plannedSets } from './sets';
import type { RoutineStop } from './sets';

const set = (weight: number | null, reps: number) => ({ weight, reps });

describe('plannedSets', () => {
    it('starts every set from the same set last time, so a climb carries over', () => {
        const last = [set(40, 10), set(50, 8), set(60, 6)];

        expect(plannedSets({ count: 3, recorded: [], last })).toEqual(last);
        expect(
            plannedSets({ count: 3, recorded: [set(40, 10)], last }).slice(1),
        ).toEqual(last.slice(1));
    });

    it('works for heavy to light too', () => {
        const last = [set(80, 5), set(70, 8), set(60, 10)];

        expect(plannedSets({ count: 3, recorded: [], last })).toEqual(last);
    });

    it('follows today when the weight stayed the same between those sets last time', () => {
        const last = [set(60, 8), set(60, 8), set(60, 7)];

        expect(plannedSets({ count: 3, recorded: [set(65, 8)], last })).toEqual(
            [set(65, 8), set(65, 8), set(65, 7)],
        );
    });

    it('goes back to last time where the weight changed', () => {
        const last = [set(60, 8), set(60, 8), set(70, 5)];

        expect(
            plannedSets({ count: 3, recorded: [set(65, 8)], last })[2],
        ).toEqual(set(70, 5));
    });

    it('repeats the set before when last time had no such set', () => {
        expect(
            plannedSets({
                count: 4,
                recorded: [set(60, 8), set(60, 8), set(62.5, 6)],
                last: [set(60, 8), set(60, 8)],
            })[3],
        ).toEqual(set(62.5, 6));
    });

    it('is blank on a first ever set, rather than inventing a number', () => {
        expect(plannedSets({ count: 2, recorded: [], last: [] })).toEqual([
            { weight: null, reps: null },
            { weight: null, reps: null },
        ]);
    });

    it('keeps body weight as body weight, never zero', () => {
        expect(
            plannedSets({ count: 2, recorded: [], last: [set(null, 12)] }),
        ).toEqual([set(null, 12), set(null, 12)]);
    });
});

describe('nextExercise', () => {
    const stop = (
        id: number,
        performed_count: number,
        target_sets = 3,
    ): RoutineStop => ({
        id,
        name: `Exercise ${id}`,
        target_sets,
        performed_count,
    });

    it('is the next one down with sets left', () => {
        expect(nextExercise([stop(1, 3), stop(2, 3), stop(3, 1)], 1)?.id).toBe(
            3,
        );
    });

    it('comes back round to one that was skipped', () => {
        expect(nextExercise([stop(1, 0), stop(2, 3), stop(3, 3)], 3)?.id).toBe(
            1,
        );
    });

    it('is nothing when every exercise has its sets', () => {
        expect(nextExercise([stop(1, 3), stop(2, 4)], 2)).toBeNull();
    });

    it('never offers the exercise already on screen', () => {
        expect(nextExercise([stop(1, 0), stop(2, 3)], 1)).toBeNull();
    });

    it('starts from the top for an exercise that is not on the routine', () => {
        expect(nextExercise([stop(1, 3), stop(2, 0)], 99)?.id).toBe(2);
    });
});
