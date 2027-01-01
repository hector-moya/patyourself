import { router } from '@inertiajs/react';
import { Minus, Plus } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { FormEvent, ReactNode } from 'react';

import { Button } from '@/patyourself/primitives';
import { plannedSets } from '@/patyourself/training/sets';
import type {
    RecordedSet,
    SetNumbers,
    StartingNumbers,
} from '@/patyourself/training/sets';
import sets from '@/routes/occurrences/sets';

const NO_CONNECTION = 'Not saved: no connection. Your numbers are still here.';
const NOT_SAVED = 'Not saved. Reload the page and try again.';

/** The smallest pair of plates most gyms have. */
const WEIGHT_STEP = 2.5;

/** What is in the two fields, as typed. */
interface Draft {
    weight: string;
    reps: string;
}

/** One row of the table: a set that is saved, the one being entered, or one
 *  still to come. */
export interface SetRow {
    number: number;
    state: 'recorded' | 'current' | 'upcoming';
    /** The saved set behind the row, or null when there is none yet. */
    id: number | null;
    weight: string;
    reps: string;
}

export interface SetEntryState {
    rows: SetRow[];
    /** The set in the fields, or null once there is nothing left to enter. */
    current: { number: number; isCorrection: boolean } | null;
    draft: Draft;
    saving: boolean;
    problem: string | null;
    /** Whether the last press failed in a way that pressing again may fix. */
    canRetry: boolean;
    /** What the last press did, for a person who cannot see the table change. */
    announcement: string;
    typeWeight: (value: string) => void;
    typeReps: (value: string) => void;
    stepWeight: (direction: 1 | -1) => void;
    stepReps: (direction: 1 | -1) => void;
    save: () => void;
    change: (id: number) => void;
    cancelChange: () => void;
    remove: () => void;
    addAnother: () => void;
}

/**
 * Everything the exercise screen knows about entering sets, held once because
 * it is drawn twice: the table in the page and the fields under the thumb.
 *
 * What the fields show is worked out rather than stored. Only typing is state,
 * and it is filed under the set it was typed for, so saving one set or opening
 * another can never leave the old numbers behind in the fields.
 */
export function useSetEntry({
    occurrenceId,
    exerciseId,
    targetSets,
    targetReps,
    recorded,
    last,
}: {
    occurrenceId: number;
    exerciseId: number;
    /** Null for an exercise that is not on the routine: there is always one
     *  more set to enter, because nothing says how many there should be. */
    targetSets: number | null;
    targetReps: number | null;
    recorded: RecordedSet[];
    last: SetNumbers[];
}): SetEntryState {
    const [changingId, setChangingId] = useState<number | null>(null);
    const [addingAfter, setAddingAfter] = useState<number | null>(null);
    const [typed, setTyped] = useState<{ slot: string; draft: Draft } | null>(
        null,
    );
    const [saving, setSaving] = useState(false);
    const [announcement, setAnnouncement] = useState('');
    const [problem, setProblem] = useState<{
        slot: string;
        text: string;
        canRetry: boolean;
    } | null>(null);

    const count = recorded.length;
    const total = Math.max(
        targetSets ?? count + 1,
        addingAfter === count ? count + 1 : count,
    );
    const changingIndex = recorded.findIndex((set) => set.id === changingId);
    const isCorrection = changingIndex !== -1;
    const currentIndex = isCorrection
        ? changingIndex
        : count < total
          ? count
          : null;

    const slot = isCorrection ? `change-${changingId}` : `set-${count}`;
    const startsFrom: StartingNumbers = isCorrection
        ? recorded[changingIndex]
        : (plannedSets({ count: total, recorded, last })[count] ?? {
              weight: null,
              reps: null,
          });
    const draft =
        typed?.slot === slot
            ? typed.draft
            : {
                  weight: asText(startsFrom.weight),
                  reps: asText(startsFrom.reps),
              };

    // The sets still to come follow what is in the fields, so the table always
    // says what the next press leads to.
    const planned = plannedSets({
        count: total,
        recorded:
            currentIndex === null || isCorrection
                ? recorded
                : [...recorded, asNumbers(draft)],
        last,
    });

    const rows = planned.map((numbers, index): SetRow => {
        const isCurrent = index === currentIndex;

        return {
            number: index + 1,
            state: isCurrent
                ? 'current'
                : index < count
                  ? 'recorded'
                  : 'upcoming',
            id: recorded[index]?.id ?? null,
            weight: isCurrent ? draft.weight : asText(numbers.weight),
            reps: isCurrent ? draft.reps : asText(numbers.reps),
        };
    });

    function edit(change: Partial<Draft>) {
        setTyped({ slot, draft: { ...draft, ...change } });
        setProblem(null);
        setAnnouncement('');
    }

    const requestOptions = (done: string) => ({
        preserveScroll: true,
        onStart: () => {
            setSaving(true);
            setProblem(null);
            setAnnouncement('');
        },
        onSuccess: () => {
            setAnnouncement(done);
            setTyped(null);
            setChangingId(null);
            setAddingAfter(null);
        },
        onError: (errors: Record<string, string>) =>
            setProblem({
                slot,
                text: Object.values(errors)[0] ?? NOT_SAVED,
                canRetry: false,
            }),
        // Both answer false, which is how Inertia is told the failure has been
        // dealt with here rather than by its own error screen.
        onNetworkError: () => {
            setProblem({ slot, text: NO_CONNECTION, canRetry: true });

            return false;
        },
        onHttpException: () => {
            setProblem({ slot, text: NOT_SAVED, canRetry: true });

            return false;
        },
        onFinish: () => setSaving(false),
    });

    return {
        rows,
        current:
            currentIndex === null
                ? null
                : { number: currentIndex + 1, isCorrection },
        draft,
        saving,
        problem: problem?.slot === slot ? problem.text : null,
        canRetry: problem?.slot === slot && problem.canRetry,
        announcement,
        typeWeight: (value) => edit({ weight: onlyDecimal(value) }),
        typeReps: (value) => edit({ reps: value.replace(/\D/g, '') }),
        stepWeight: (direction) => {
            const next = Number(draft.weight || 0) + direction * WEIGHT_STEP;

            // Stepping off the bottom is body weight, which is blank. Zero is
            // a weight, and can still be typed.
            edit({ weight: next > 0 ? String(round(next)) : '' });
        },
        stepReps: (direction) =>
            edit({
                reps: String(
                    draft.reps === ''
                        ? (targetReps ?? 1)
                        : Math.max(Number(draft.reps) + direction, 1),
                ),
            }),
        save: () => {
            if (saving) {
                return;
            }

            const numbers = {
                weight: draft.weight === '' ? null : draft.weight,
                reps: draft.reps,
            };

            if (isCorrection) {
                router.patch(
                    sets.update.url({
                        occurrence: occurrenceId,
                        performedSet: recorded[changingIndex].id,
                    }),
                    numbers,
                    requestOptions(`Set ${changingIndex + 1} saved`),
                );

                return;
            }

            router.post(
                sets.store.url(occurrenceId),
                { exercise_id: exerciseId, ...numbers },
                requestOptions(`Set ${count + 1} saved`),
            );
        },
        change: (id) => {
            setTyped(null);
            setProblem(null);
            setChangingId(id);
        },
        cancelChange: () => {
            setTyped(null);
            setProblem(null);
            setChangingId(null);
        },
        remove: () => {
            if (saving || !isCorrection) {
                return;
            }

            router.delete(
                sets.destroy.url({
                    occurrence: occurrenceId,
                    performedSet: recorded[changingIndex].id,
                }),
                requestOptions(`Set ${changingIndex + 1} removed`),
            );
        },
        addAnother: () => setAddingAfter(count),
    };
}

/**
 * The set being entered, held at the bottom of the screen where a thumb is.
 *
 * Saving is always a press. The fields arrive filled in with the person's own
 * earlier numbers, and a full-width button says which set it is about to save.
 */
export default function SetEntry({
    entry,
    whenDone,
}: {
    entry: SetEntryState;
    /** What to offer once every planned set is saved: the way onwards. */
    whenDone: ReactNode;
}) {
    const { current } = entry;
    const dockRef = useRef<HTMLDivElement>(null);
    const hasOpened = useRef(false);
    const step =
        current === null ? 'done' : `${current.number}-${current.isCorrection}`;

    // Opening a set, cancelling one and saving the last all take away the
    // control that was pressed, and the keyboard's place on the page with it.
    // Hand that to the main button. Never on arrival, and never away from
    // something that still has it.
    useEffect(() => {
        if (hasOpened.current && document.activeElement === document.body) {
            dockRef.current
                ?.querySelector<HTMLElement>('a, [type="submit"]')
                ?.focus({ preventScroll: true });
        }

        hasOpened.current = true;
    }, [step]);

    return (
        <div ref={dockRef}>
            <Dock entry={entry} whenDone={whenDone} />
        </div>
    );
}

function Dock({
    entry,
    whenDone,
}: {
    entry: SetEntryState;
    whenDone: ReactNode;
}) {
    const { current, draft, problem } = entry;

    if (current === null) {
        return (
            <div className="flex flex-col gap-2 px-4 py-3 lg:px-0">
                {whenDone}
                <Button variant="ghost" full onClick={entry.addAnother}>
                    Add another set
                </Button>
            </div>
        );
    }

    return (
        <form
            noValidate
            data-testid="set-entry"
            className="flex flex-col gap-3 px-4 py-3 lg:px-0"
            onSubmit={(event: FormEvent) => {
                event.preventDefault();
                entry.save();
            }}
        >
            {current.isCorrection && (
                <div className="flex min-h-11 items-center justify-between gap-3">
                    <p className="font-semibold text-foreground">
                        Changing set {current.number}
                    </p>
                    <Button variant="ghost" onClick={entry.cancelChange}>
                        Cancel
                    </Button>
                </div>
            )}

            <div className="grid grid-cols-2 gap-3">
                <NumberField
                    label="Weight, kg"
                    less="Less weight"
                    more="More weight"
                    inputMode="decimal"
                    value={draft.weight}
                    onType={entry.typeWeight}
                    onStep={entry.stepWeight}
                />
                <NumberField
                    label="Reps"
                    less="Fewer reps"
                    more="More reps"
                    inputMode="numeric"
                    value={draft.reps}
                    onType={entry.typeReps}
                    onStep={entry.stepReps}
                />
            </div>

            {problem ? (
                <p role="alert" className="text-sm text-destructive">
                    {problem}
                </p>
            ) : (
                draft.weight === '' &&
                draft.reps !== '' && (
                    <p className="text-sm text-muted-foreground">
                        No weight: saves as body weight.
                    </p>
                )
            )}

            <Button type="submit" size="lg" full disabled={entry.saving}>
                {entry.canRetry ? 'Try again' : `Save set ${current.number}`}
            </Button>

            {current.isCorrection && (
                <Button
                    variant="ghost"
                    full
                    disabled={entry.saving}
                    onClick={entry.remove}
                >
                    Remove this set
                </Button>
            )}
        </form>
    );
}

function NumberField({
    label,
    less,
    more,
    inputMode,
    value,
    onType,
    onStep,
}: {
    label: string;
    less: string;
    more: string;
    inputMode: 'decimal' | 'numeric';
    value: string;
    onType: (value: string) => void;
    onStep: (direction: 1 | -1) => void;
}) {
    const id = useId();
    const step =
        'flex w-12 shrink-0 touch-manipulation items-center justify-center text-foreground active:bg-muted focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring';

    return (
        <div className="flex min-w-0 flex-col gap-1">
            <label htmlFor={id} className="text-sm text-muted-foreground">
                {label}
            </label>
            <div className="flex h-14 items-stretch overflow-hidden rounded-xl border border-control bg-background">
                <button
                    type="button"
                    aria-label={less}
                    className={step}
                    onClick={() => onStep(-1)}
                >
                    <Minus className="size-5" aria-hidden="true" />
                </button>
                {/* Text rather than number: a number field drops "62,5" on the
                    floor, and its own arrows are too small to press. */}
                <input
                    id={id}
                    type="text"
                    inputMode={inputMode}
                    autoComplete="off"
                    value={value}
                    onChange={(event) => onType(event.target.value)}
                    onFocus={(event) => event.target.select()}
                    className="w-full min-w-0 flex-1 bg-transparent text-center text-xl font-bold text-foreground tabular-nums focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
                />
                <button
                    type="button"
                    aria-label={more}
                    className={step}
                    onClick={() => onStep(1)}
                >
                    <Plus className="size-5" aria-hidden="true" />
                </button>
            </div>
        </div>
    );
}

function asText(value: number | null): string {
    return value === null ? '' : String(value);
}

function asNumbers(draft: Draft): StartingNumbers {
    return {
        weight: draft.weight === '' ? null : Number(draft.weight),
        reps: draft.reps === '' ? null : Number(draft.reps),
    };
}

/** Digits and one decimal mark, whichever mark the keyboard offers. */
function onlyDecimal(value: string): string {
    const [whole, ...rest] = value
        .replace(/,/g, '.')
        .replace(/[^\d.]/g, '')
        .split('.');

    return rest.length === 0 ? whole : `${whole}.${rest.join('')}`;
}

/** Two places, which is what the column holds. */
function round(value: number): number {
    return Math.round(value * 100) / 100;
}
