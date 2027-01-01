import type * as InertiaReact from '@inertiajs/react';
import { fireEvent, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vitest';

const page = { url: '/loops/create', props: { unread_notifications_count: 0 } };
vi.mock('@inertiajs/react', async (importOriginal) => {
    const actual = await importOriginal<typeof InertiaReact>();

    return {
        ...actual,
        Head: () => null,
        usePage: () => page,
    };
});

import LoopsCreate from './create';

describe('LoopsCreate', () => {
    it('posts to the loops store', () => {
        const { container } = render(<LoopsCreate />);
        const form = container.querySelector('form');

        expect(form).toHaveAttribute('action', '/loops');
        expect(form).toHaveAttribute('method', 'post');
    });

    it('asks for the whole chain, in order', () => {
        render(<LoopsCreate />);

        for (const stage of ['Cue', 'Craving', 'Response', 'Reward']) {
            expect(screen.getByLabelText(stage)).toBeRequired();
        }
    });

    /**
     * The landing page explains each stage before sign-up; the form must use
     * the same words, or the person meets two definitions of one idea.
     */
    it('describes each stage in the landing page words', () => {
        render(<LoopsCreate />);

        for (const hint of [
            'The signal that starts it — coffee at 7am, keys in the bowl.',
            'The pull behind it. What you actually want.',
            'The action — shrunk until it takes two minutes.',
            'The payoff. A quiet pat on the back.',
        ]) {
            expect(screen.getByText(hint)).toBeInTheDocument();
        }
    });

    /**
     * A loop without a first experiment can never carry an action, so the form
     * never lets one through without it.
     */
    it('requires the first experiment', () => {
        render(<LoopsCreate />);

        expect(screen.getByLabelText(/what will you try/i)).toHaveAttribute(
            'name',
            'strategy[approach]',
        );
        expect(screen.getByLabelText(/what will you try/i)).toBeRequired();

        const points = Array.from(
            screen
                .getByLabelText(/where in the chain/i)
                .querySelectorAll('option'),
        ).map((option) => option.getAttribute('value'));

        expect(points).toEqual(['cue', 'craving', 'response', 'reward']);
    });

    it('drops the action fields entirely when the action is not scheduled now', async () => {
        render(<LoopsCreate />);

        expect(screen.getByLabelText(/what to do/i)).toBeInTheDocument();

        await userEvent.click(screen.getByLabelText(/schedule it now/i));

        // Not merely hidden: an unrendered input is not submitted, which is
        // what keeps a half-filled action from reaching the server.
        expect(screen.queryByLabelText(/what to do/i)).not.toBeInTheDocument();
    });

    it('swaps time and frequency for an anchor when the action hangs off something else', async () => {
        render(<LoopsCreate />);

        expect(screen.getByLabelText(/^time$/i)).toBeInTheDocument();

        // `fireEvent`, not `userEvent.selectOptions` — see the note in
        // action-layer.test.tsx: its leading `input` event races Inertia's
        // dirty-tracking and snaps the select back under jsdom.
        fireEvent.change(screen.getByLabelText(/^when$/i), {
            target: { value: 'anchored' },
        });

        expect(screen.getByLabelText(/after what/i)).toBeInTheDocument();
        expect(screen.queryByLabelText(/^time$/i)).not.toBeInTheDocument();
        expect(screen.queryByLabelText(/how often/i)).not.toBeInTheDocument();
    });
});
