import { Check } from 'lucide-react';

import { cn } from '@/lib/utils';
import type { SetEntryState, SetRow } from '@/patyourself/training/set-entry';

const ROW =
    'grid w-full grid-cols-[3.25rem_1fr_1fr_2.5rem] items-center text-center';

/**
 * Every set of this exercise at a glance: what is saved, which one you are on,
 * and what the ones after it start from.
 *
 * The set being entered is the only row that is marked, and its numbers follow
 * the fields below as they are typed. A saved row is a button, because a
 * mistyped set has to be put right somewhere, and the row that shows it is
 * where a person looks for that.
 *
 * A set beyond the target is a row like any other. Nothing here counts the
 * saved ones against the planned ones.
 */
export default function SetGrid({ entry }: { entry: SetEntryState }) {
    return (
        <div
            data-testid="set-grid"
            className="overflow-hidden rounded-xl border border-border bg-card"
        >
            {/* Here rather than beside the button: the button goes when the
                last set is in, and a status has to outlive what it reports. */}
            <p role="status" className="sr-only">
                {entry.announcement}
            </p>
            <div
                aria-hidden="true"
                className={cn(ROW, 'py-2 text-sm text-muted-foreground')}
            >
                <span>Set</span>
                <span>kg</span>
                <span>Reps</span>
            </div>
            <ol className="divide-y divide-border border-t border-border">
                {entry.rows.map((row) => (
                    <SetRowItem
                        key={row.number}
                        row={row}
                        onChange={entry.change}
                    />
                ))}
            </ol>
        </div>
    );
}

function SetRowItem({
    row,
    onChange,
}: {
    row: SetRow;
    onChange: (id: number) => void;
}) {
    const { number, state, id } = row;
    const isCurrent = state === 'current';

    const cells = (
        <>
            <span>{number}</span>
            <span data-testid={`set-weight-${number}`}>
                {row.weight === '' ? (
                    <Blank
                        label={
                            state === 'recorded'
                                ? 'body weight'
                                : 'no weight yet'
                        }
                    />
                ) : (
                    row.weight
                )}
            </span>
            <span data-testid={`set-reps-${number}`}>
                {row.reps === '' ? <Blank label="no reps yet" /> : row.reps}
            </span>
            <span className="flex justify-center" aria-hidden="true">
                <span
                    className={cn(
                        'flex size-6 items-center justify-center rounded-full border-2',
                        state === 'recorded' &&
                            'border-success bg-success text-success-foreground',
                        isCurrent && 'border-primary',
                        state === 'upcoming' && 'border-border',
                    )}
                >
                    {state === 'recorded' && (
                        <Check className="size-4" strokeWidth={3} />
                    )}
                </span>
            </span>
        </>
    );

    if (state === 'recorded' && id !== null) {
        return (
            <li data-testid={`set-row-settled-${number}`}>
                <button
                    type="button"
                    aria-label={`Change set ${number}: ${row.weight === '' ? 'body weight' : `${row.weight} kg`}, ${row.reps} reps`}
                    onClick={() => onChange(id)}
                    className={cn(
                        ROW,
                        'min-h-12 text-lg text-foreground tabular-nums focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
                    )}
                >
                    {cells}
                </button>
            </li>
        );
    }

    return (
        <li
            data-testid={`set-row-open-${number}`}
            aria-current={isCurrent ? 'step' : undefined}
            className={cn(
                ROW,
                'min-h-12 text-lg tabular-nums',
                isCurrent
                    ? 'bg-accent font-bold text-foreground shadow-[inset_4px_0_0_var(--primary)]'
                    : 'text-muted-foreground',
            )}
        >
            {cells}
        </li>
    );
}

/** A dash to look at, and the words for it. */
function Blank({ label }: { label: string }) {
    return (
        <>
            <span aria-hidden="true">–</span>
            <span className="sr-only">{label}</span>
        </>
    );
}
