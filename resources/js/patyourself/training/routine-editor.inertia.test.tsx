import { createInertiaApp } from '@inertiajs/react';
import { fireEvent, screen, waitFor } from '@testing-library/react';
import { beforeAll, expect, it, vi } from 'vitest';

import RoutineEditor from './routine-editor';

/**
 * The offer of an exercise that is already there, against the real Inertia.
 *
 * `routine-editor.test.tsx` stands in for `Form`, and a stand-in agrees with
 * whatever it is asked. This offer once relied on a callback the real `Form`
 * accepts in its types and then drops, and every test passed. Only the network
 * is faked here.
 *
 * Inertia's router starts once per page, so this is one walk from start to end.
 */
const requests: { url: string; data: unknown }[] = [];

/** What the server answers each submitted form with, in order. */
const answers: { errors: Record<string, string>; flash?: unknown }[] = [];

function page(errors: Record<string, string> = {}, flash: unknown = {}) {
    return {
        component: 'Loop',
        url: '/loops/1',
        version: null,
        props: { errors },
        flash,
        rescuedProps: [],
    };
}

const DUPLICATE = {
    errors: { name: 'That one is already in the catalogue.' },
    flash: {
        existing_exercise: {
            action_id: 7,
            id: 42,
            name: 'Nordic Curl',
            category: 'strength',
            equipment: 'body only',
            is_own: false,
        },
    },
};

/** Two actions, as a loop's screen has. One component throughout: a new one on
 *  each answer would start the pickers over. */
function LoopScreen() {
    return (
        <>
            <RoutineEditor actionId={7} rows={[]} />
            <RoutineEditor actionId={8} rows={[]} />
        </>
    );
}

beforeAll(async () => {
    window.history.replaceState({}, '', '/loops/1');
    window.scrollTo = vi.fn() as unknown as typeof window.scrollTo;
    document.body.innerHTML = '<div id="app"></div>';

    await createInertiaApp({
        page: page(),
        progress: false,
        resolve: () => LoopScreen,
        http: {
            request: async (config: { url: string; data?: unknown }) => {
                if (config.url.includes('/exercises?')) {
                    return {
                        status: 200,
                        headers: {},
                        data: JSON.stringify({
                            exercises: [],
                            equipment: ['barbell', 'body only'],
                        }),
                    };
                }

                requests.push({ url: config.url, data: config.data });
                const { errors, flash } = answers.shift() ?? { errors: {} };

                return {
                    status: 200,
                    headers: { 'x-inertia': 'true' },
                    data: JSON.stringify(page(errors, flash)),
                };
            },
        },
    } as unknown as Parameters<typeof createInertiaApp>[0]);
});

it('offers the one that is already there, and uses it with the sets typed', async () => {
    const [search] = await screen.findAllByLabelText('Search the catalogue');
    fireEvent.change(search, { target: { value: 'nordic curl' } });
    fireEvent.keyDown(search, { key: 'Enter' });
    fireEvent.click(await screen.findByRole('button', { name: /as your own/ }));

    // The button pressed is gone, so focus has to go somewhere useful.
    expect(screen.getByLabelText('Name')).toHaveFocus();

    fireEvent.change(screen.getByLabelText('Sets'), { target: { value: '5' } });

    answers.push(DUPLICATE);
    fireEvent.submit(screen.getByTestId('routine-own-form'));
    expect(
        await screen.findByRole('button', {
            name: 'Use Nordic Curl · body only',
        }),
    ).toHaveClass('py-btn--wrap');
    expect(
        screen.getByText('That one is already in the catalogue.'),
    ).toBeInTheDocument();

    // Another try that fails for another reason: the offer no longer fits.
    answers.push({ errors: { name: 'Give the exercise a name.' } });
    fireEvent.submit(screen.getByTestId('routine-own-form'));
    await screen.findByText('Give the exercise a name.');
    expect(
        screen.queryByRole('button', { name: /^Use / }),
    ).not.toBeInTheDocument();

    // An answer meant for the other routine on this screen is not offered here.
    answers.push({
        ...DUPLICATE,
        flash: {
            existing_exercise: {
                ...DUPLICATE.flash.existing_exercise,
                action_id: 8,
            },
        },
    });
    fireEvent.submit(screen.getByTestId('routine-own-form'));
    await screen.findByText('That one is already in the catalogue.');
    expect(
        screen.queryByRole('button', { name: /^Use / }),
    ).not.toBeInTheDocument();

    answers.push(DUPLICATE);
    fireEvent.submit(screen.getByTestId('routine-own-form'));
    fireEvent.click(await screen.findByRole('button', { name: /^Use / }));

    expect(screen.queryByTestId('routine-own-form')).not.toBeInTheDocument();
    expect(screen.getByLabelText('Sets')).toHaveFocus();
    expect(screen.getByLabelText('Sets')).toHaveValue(5);

    answers.push({ errors: {} });
    fireEvent.submit(screen.getByTestId('routine-add-form'));
    await waitFor(() =>
        expect(screen.queryByTestId('routine-add-form')).toBeNull(),
    );

    expect(requests.at(-1)).toEqual({
        url: expect.stringMatching(/\/actions\/7\/exercises$/),
        data: {
            exercise_id: '42',
            target_sets: '5',
            target_reps: '10',
        },
    });
});
