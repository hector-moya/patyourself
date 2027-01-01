import type * as InertiaReact from '@inertiajs/react';
import { act, fireEvent, render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

type Options = {
    onStart?: () => void;
    onSuccess?: () => void;
    onError?: (errors: Record<string, string>) => void;
    onNetworkError?: () => boolean | void;
    onHttpException?: () => boolean | void;
    onFinish?: () => void;
};

/** Every write the screen asked for, in order, with its callbacks. */
const sent: {
    method: string;
    url: string;
    data: Record<string, unknown>;
    options: Options;
}[] = [];

/** The router is stood in for, so a press resolves here with no server behind
 *  it and each test can decide how the request ends. */
vi.mock('@inertiajs/react', async (importOriginal) => {
    const actual = await importOriginal<typeof InertiaReact>();
    const write =
        (method: string) =>
        (url: string, data: Record<string, unknown>, options: Options) => {
            sent.push({ method, url, data, options });
            options.onStart?.();
        };

    return {
        ...actual,
        router: {
            post: write('post'),
            patch: write('patch'),
            delete: (url: string, options: Options) =>
                write('delete')(url, {}, options),
        },
    };
});

import SetEntry, { useSetEntry } from './set-entry';
import SetGrid from './set-grid';
import type { RecordedSet, SetNumbers } from './sets';

/** The two halves together, the way the exercise screen holds them. */
function Recorder({
    targetSets = 3,
    targetReps = 8,
    recorded = [],
    last = [],
}: {
    targetSets?: number | null;
    targetReps?: number | null;
    recorded?: RecordedSet[];
    last?: SetNumbers[];
}) {
    const entry = useSetEntry({
        occurrenceId: 42,
        exerciseId: 7,
        targetSets,
        targetReps,
        recorded,
        last,
    });

    return (
        <>
            <SetGrid entry={entry} />
            <SetEntry entry={entry} whenDone={<a href="/next">Next: Row</a>} />
        </>
    );
}

const recorded = (...numbers: [number | null, number][]): RecordedSet[] =>
    numbers.map(([weight, reps], index) => ({ id: index + 1, weight, reps }));
const weight = () => screen.getByLabelText<HTMLInputElement>('Weight, kg');
const reps = () => screen.getByLabelText<HTMLInputElement>('Reps');
const press = (name: string | RegExp) =>
    fireEvent.click(screen.getByRole('button', { name }));
const type = (field: HTMLInputElement, value: string) =>
    fireEvent.change(field, { target: { value } });
const cell = (kind: 'weight' | 'reps', set: number) =>
    screen.getByTestId(`set-${kind}-${set}`);

describe('SetGrid', () => {
    beforeEach(() => {
        sent.length = 0;
    });

    /** It was once a checkbox that could never be checked: it announced a state
     *  it never held. Saving a set is a press, so it is a button. */
    it('offers a submit button to save a set, not a checkbox that can never be checked', () => {
        render(<Recorder targetSets={1} />);

        expect(
            screen.getByRole('button', { name: 'Save set 1' }),
        ).toHaveAttribute('type', 'submit');
        expect(screen.queryByRole('checkbox')).not.toBeInTheDocument();
    });

    /** `RecordSetTest` owns the other half: that this payload against this
     *  route lands a set with these numbers. */
    it('posts the set’s weight, reps and exercise to the sets route', () => {
        render(<Recorder />);

        type(weight(), '60');
        type(reps(), '10');
        press('Save set 1');

        expect(sent).toHaveLength(1);
        expect(sent[0]).toMatchObject({
            method: 'post',
            url: '/occurrences/42/sets',
            data: { exercise_id: 7, weight: '60', reps: '10' },
        });
    });

    it('saves only the set you are on, never the ones after it', () => {
        render(
            <Recorder
                last={[
                    { weight: 40, reps: 10 },
                    { weight: 50, reps: 8 },
                    { weight: 60, reps: 6 },
                ]}
            />,
        );

        press('Save set 1');

        expect(sent).toHaveLength(1);
        expect(sent[0].data).toEqual({
            exercise_id: 7,
            weight: '40',
            reps: '10',
        });
    });

    it('saves a body-weight set as reps with no weight, and says so first', () => {
        render(<Recorder />);

        type(reps(), '12');
        expect(
            screen.getByText('No weight: saves as body weight.'),
        ).toBeInTheDocument();
        press('Save set 1');

        expect(sent[0].data).toEqual({
            exercise_id: 7,
            weight: null,
            reps: '12',
        });
    });

    it('carries weight down to the sets below as it is typed', () => {
        render(<Recorder />);

        type(weight(), '60');

        expect(cell('weight', 2)).toHaveTextContent('60');
        expect(cell('weight', 3)).toHaveTextContent('60');
    });

    it('never changes a set above the one being typed', () => {
        render(<Recorder recorded={recorded([60, 8])} />);

        type(weight(), '75');

        expect(cell('weight', 1)).toHaveTextContent('60');
        expect(cell('weight', 2)).toHaveTextContent('75');
        expect(cell('weight', 3)).toHaveTextContent('75');
    });

    it('fills in the same set from last time, and leaves every number editable', () => {
        render(
            <Recorder
                recorded={recorded([40, 10])}
                last={[
                    { weight: 40, reps: 10 },
                    { weight: 50, reps: 8 },
                    { weight: 60, reps: 6 },
                ]}
            />,
        );

        expect(weight()).toHaveValue('50');
        expect(reps()).toHaveValue('8');
        expect(cell('weight', 3)).toHaveTextContent('60');
        expect(cell('reps', 3)).toHaveTextContent('6');

        type(weight(), '45');
        type(reps(), '9');

        expect(weight()).toHaveValue('45');
        expect(reps()).toHaveValue('9');
    });

    it('repeats the set just saved when there is no last time', () => {
        render(<Recorder recorded={recorded([60, 8])} />);

        expect(weight()).toHaveValue('60');
        expect(reps()).toHaveValue('8');
    });

    it('moves on to the next set once one is saved', () => {
        const last = [
            { weight: 40, reps: 10 },
            { weight: 50, reps: 8 },
        ];
        const { rerender } = render(<Recorder last={last} />);

        type(weight(), '42.5');
        press('Save set 1');
        rerender(<Recorder last={last} recorded={recorded([42.5, 10])} />);
        act(() => {
            sent[0].options.onSuccess?.();
            sent[0].options.onFinish?.();
        });

        expect(
            screen.getByRole('button', { name: 'Save set 2' }),
        ).toBeEnabled();
        expect(weight()).toHaveValue('50');
    });

    it('marks the set you are on, and no other', () => {
        const { container } = render(<Recorder recorded={recorded([60, 8])} />);

        expect(
            container.querySelectorAll('[aria-current="step"]'),
        ).toHaveLength(1);
        expect(screen.getByTestId('set-row-open-2')).toHaveAttribute(
            'aria-current',
            'step',
        );
    });

    it('shows a saved body-weight set as body weight, never 0', () => {
        render(<Recorder targetSets={1} recorded={recorded([null, 12])} />);

        expect(cell('weight', 1)).toHaveTextContent('body weight');
        expect(cell('weight', 1).textContent).not.toMatch(/0/);
    });

    it('renders exactly the target number of rows once some sets are saved', () => {
        render(<Recorder recorded={recorded([60, 10], [60, 10])} />);

        expect(screen.getByTestId('set-row-settled-1')).toBeInTheDocument();
        expect(screen.getByTestId('set-row-settled-2')).toBeInTheDocument();
        expect(screen.getByTestId('set-row-open-3')).toBeInTheDocument();
        expect(screen.queryByTestId('set-row-open-4')).not.toBeInTheDocument();
    });
});

describe('SetEntry', () => {
    beforeEach(() => {
        sent.length = 0;
    });

    it('steps weight by 2.5 and reps by one', () => {
        render(<Recorder last={[{ weight: 60, reps: 8 }]} />);

        press('More weight');
        press('More weight');
        press('Less weight');
        press('Fewer reps');
        press('More reps');
        press('More reps');

        expect(weight()).toHaveValue('62.5');
        expect(reps()).toHaveValue('9');
    });

    it('steps down to body weight rather than to zero, and never below one rep', () => {
        render(<Recorder last={[{ weight: 2.5, reps: 1 }]} />);

        press('Less weight');
        press('Fewer reps');
        expect(weight()).toHaveValue('');
        expect(reps()).toHaveValue('1');

        press('Less weight');
        expect(weight()).toHaveValue('');
    });

    it('starts the reps from the person’s own target on a first press, not before', () => {
        render(<Recorder targetReps={8} />);

        expect(reps()).toHaveValue('');
        press('More reps');
        expect(reps()).toHaveValue('8');
    });

    it('takes a comma for a decimal mark and drops anything that is not a number', () => {
        render(<Recorder />);

        type(weight(), '62,5kg');
        type(reps(), '8x');

        expect(weight()).toHaveValue('62.5');
        expect(reps()).toHaveValue('8');
    });

    it('offers what comes next, and another set, once the planned ones are saved', () => {
        render(
            <Recorder targetSets={2} recorded={recorded([60, 8], [60, 7])} />,
        );

        expect(screen.getByRole('link', { name: 'Next: Row' })).toBeVisible();
        expect(screen.queryByLabelText('Reps')).not.toBeInTheDocument();

        press('Add another set');

        expect(screen.getByTestId('set-row-open-3')).toBeInTheDocument();
        expect(weight()).toHaveValue('60');
        press('Save set 3');
        expect(sent[0]).toMatchObject({
            method: 'post',
            data: { weight: '60', reps: '7' },
        });
    });

    it('changes a saved set when its row is pressed', () => {
        render(<Recorder recorded={recorded([60, 8], [600, 8])} />);

        press('Change set 2: 600 kg, 8 reps');
        expect(weight()).toHaveValue('600');
        type(weight(), '60');
        press('Save set 2');

        expect(sent[0]).toMatchObject({
            method: 'patch',
            url: '/occurrences/42/sets/2',
            data: { weight: '60', reps: '8' },
        });

        act(() => sent[0].options.onSuccess?.());
        expect(screen.getByTestId('set-row-open-3')).toHaveAttribute(
            'aria-current',
            'step',
        );
    });

    /** The row pressed stops being a button while its set is open, and Cancel
     *  goes when it is pressed. Neither may leave a keyboard nowhere. */
    it('keeps the keyboard in place when the pressed control goes away', () => {
        render(<Recorder targetSets={1} recorded={recorded([60, 8])} />);

        const row = screen.getByRole('button', { name: /^Change set 1/ });
        row.focus();
        fireEvent.click(row);
        expect(
            screen.getByRole('button', { name: 'Save set 1' }),
        ).toHaveFocus();

        const cancel = screen.getByRole('button', { name: 'Cancel' });
        cancel.focus();
        fireEvent.click(cancel);
        expect(screen.getByRole('link', { name: 'Next: Row' })).toHaveFocus();
    });

    it('removes a saved set', () => {
        render(<Recorder recorded={recorded([60, 8])} />);

        press(/^Change set 1/);
        press('Remove this set');

        expect(sent[0]).toMatchObject({
            method: 'delete',
            url: '/occurrences/42/sets/1',
        });
    });

    it('leaves the saved numbers alone when a change is cancelled', () => {
        render(<Recorder recorded={recorded([60, 8])} />);

        press(/^Change set 1/);
        type(weight(), '99');
        press('Cancel');

        expect(sent).toHaveLength(0);
        expect(cell('weight', 1)).toHaveTextContent('60');
        press(/^Change set 1/);
        expect(weight()).toHaveValue('60');
    });

    it('says a set was not saved when the connection drops, and keeps the numbers', () => {
        render(<Recorder last={[{ weight: 60, reps: 8 }]} />);

        type(reps(), '9');
        press('Save set 1');

        let handled: boolean | void = undefined;
        act(() => {
            handled = sent[0].options.onNetworkError?.();
            sent[0].options.onFinish?.();
        });

        expect(handled).toBe(false);
        expect(screen.getByRole('alert')).toHaveTextContent(
            'Not saved: no connection. Your numbers are still here.',
        );
        expect(reps()).toHaveValue('9');

        press('Try again');
        expect(sent[1].data).toEqual(sent[0].data);
    });

    it('says so when the server refuses for a reason of its own', () => {
        render(<Recorder last={[{ weight: 60, reps: 8 }]} />);

        press('Save set 1');
        act(() => {
            expect(sent[0].options.onHttpException?.()).toBe(false);
            sent[0].options.onFinish?.();
        });

        expect(screen.getByRole('alert')).toHaveTextContent(
            'Not saved. Reload the page and try again.',
        );
    });

    it('shows what is missing when the numbers are refused', () => {
        render(<Recorder />);

        press('Save set 1');
        act(() => {
            sent[0].options.onError?.({ reps: 'Enter the reps.' });
            sent[0].options.onFinish?.();
        });

        expect(screen.getByRole('alert')).toHaveTextContent('Enter the reps.');
        expect(
            screen.getByRole('button', { name: 'Save set 1' }),
        ).toBeEnabled();
    });

    it('says out loud that a set was saved, and stops saying it once the next is typed', () => {
        render(<Recorder last={[{ weight: 60, reps: 8 }]} />);

        expect(screen.getByRole('status')).toBeEmptyDOMElement();
        press('Save set 1');
        act(() => sent[0].options.onSuccess?.());
        expect(screen.getByRole('status')).toHaveTextContent('Set 1 saved');

        type(reps(), '9');
        expect(screen.getByRole('status')).toBeEmptyDOMElement();
    });

    it('takes one press at a time, so a double tap is one set', () => {
        render(<Recorder last={[{ weight: 60, reps: 8 }]} />);

        press('Save set 1');
        press('Save set 1');

        expect(sent).toHaveLength(1);
    });
});
