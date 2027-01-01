import type * as InertiaReact from '@inertiajs/react';
import { fireEvent, render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import type { ActiveStrategySummary, IntentionData } from '@/patyourself/types';

const { routerGetMock } = vi.hoisted(() => ({ routerGetMock: vi.fn() }));

const page = { url: '/loops', props: { unread_notifications_count: 0 } };
vi.mock('@inertiajs/react', async (importOriginal) => {
    const actual = await importOriginal<typeof InertiaReact>();

    return {
        ...actual,
        Head: () => null,
        usePage: () => page,
        router: { ...actual.router, get: routerGetMock },
    };
});

import LoopsIndex from './index';

function strategy(
    overrides: Partial<ActiveStrategySummary> = {},
): ActiveStrategySummary {
    return {
        intervention_point: 'craving',
        approach: 'Put the bowl away before sitting down',
        rationale: null,
        version: 2,
        day_of_experiment: 9,
        planned_days: 14,
        is_under_review: false,
        ...overrides,
    };
}

function intention(overrides: Partial<IntentionData> = {}): IntentionData {
    return {
        id: 1,
        title: 'Evening snacking',
        type: 'break',
        status: 'active',
        workflow: null,
        cue: 'Walking past the kitchen',
        craving: 'Something to chew on',
        response: 'Open the cupboard',
        reward: 'Ten quiet minutes',
        description: null,
        metadata: null,
        created_at: null,
        updated_at: null,
        strategy: null,
        active_action: null,
        ...overrides,
    };
}

const noFilters = { status: null, q: null };

describe('LoopsIndex', () => {
    beforeEach(() => {
        routerGetMock.mockClear();
    });

    it('shows how far into its run each experiment is', () => {
        render(
            <LoopsIndex
                intentions={[intention({ strategy: strategy() })]}
                filters={noFilters}
            />,
        );

        expect(screen.getByTestId('loop-experiment-1')).toHaveTextContent(
            /v2 · day 9 of 14/i,
        );
    });

    /**
     * Past its review date the day count stops being the useful fact — the row
     * should say what is wanted, not report an overrun.
     */
    it('asks for a verdict when a version is under review', () => {
        render(
            <LoopsIndex
                intentions={[
                    intention({
                        strategy: strategy({
                            day_of_experiment: 15,
                            planned_days: 14,
                            is_under_review: true,
                        }),
                    }),
                ]}
                filters={noFilters}
            />,
        );

        const row = screen.getByTestId('loop-experiment-1');

        expect(row).toHaveTextContent(/ready for a verdict/i);
        expect(row).not.toHaveTextContent(/day 15 of 14/i);
    });

    it('never renders an open-ended run as a countdown', () => {
        render(
            <LoopsIndex
                intentions={[
                    intention({ strategy: strategy({ planned_days: null }) }),
                ]}
                filters={noFilters}
            />,
        );

        const row = screen.getByTestId('loop-experiment-1');

        expect(row).toHaveTextContent(/open-ended/i);
        expect(row).not.toHaveTextContent(/of \d/);
    });

    /**
     * A loop with no experiment under test is a success, not neglect. The row
     * says logging continues and offers no prompt to start one.
     */
    it('reads a loop with no experiment as a good state', () => {
        render(
            <LoopsIndex
                intentions={[intention({ strategy: null })]}
                filters={noFilters}
            />,
        );

        const row = screen.getByTestId('loop-experiment-1');

        expect(row).toHaveTextContent(/no experiment · logging/i);
        expect(
            screen.queryByText(/start an experiment|overdue|needs/i),
        ).not.toBeInTheDocument();
    });

    /**
     * An unlogged occasion never expires, so the catch-up link carries no count.
     * A number there would turn the record into a scoreboard.
     */
    it('links to catch-up without counting anything back', () => {
        render(
            <LoopsIndex
                intentions={[intention({ strategy: strategy() })]}
                filters={noFilters}
            />,
        );

        const link = screen.getByRole('link', { name: /catch up/i });

        expect(link).toBeInTheDocument();
        expect(link).not.toHaveTextContent(/\d/);
    });

    describe('filter bar', () => {
        it('preserves the active search term when a status chip is tapped', () => {
            render(
                <LoopsIndex
                    intentions={[intention()]}
                    filters={{ status: null, q: 'kettle' }}
                />,
            );

            const chip = screen.getByRole('link', { name: 'paused' });

            expect(chip).toHaveAttribute(
                'href',
                '/loops?status=paused&q=kettle',
            );
        });

        it('preserves the current status filter when searching', () => {
            render(
                <LoopsIndex
                    intentions={[intention()]}
                    filters={{ status: 'paused', q: null }}
                />,
            );

            fireEvent.change(screen.getByLabelText('Search loops'), {
                target: { value: 'kettle' },
            });
            fireEvent.submit(
                screen.getByLabelText('Search loops').closest('form')!,
            );

            expect(routerGetMock).toHaveBeenCalledWith(
                '/loops',
                { status: 'paused', q: 'kettle' },
                expect.objectContaining({
                    preserveState: true,
                    preserveScroll: true,
                }),
            );
        });

        /**
         * `toHaveClass`, not `toContain` on the className string. The chip was
         * briefly rendering `py-chip--btnis-active` — a concatenation that lost
         * its separating space and styled nothing — and a substring assertion
         * passes on that happily, because the broken class still *contains*
         * "is-active".
         */
        /** Nothing in the app or in Claude sets a loop to "completed". */
        it('offers only the statuses a loop can be given', () => {
            render(
                <LoopsIndex intentions={[intention()]} filters={noFilters} />,
            );

            const chips = [...document.querySelectorAll('.l-filters a')];

            expect(chips.map((chip) => chip.textContent)).toEqual([
                'All',
                'active',
                'paused',
                'archived',
            ]);
        });

        it('marks the current status chip as active and leaves the others inactive', () => {
            render(
                <LoopsIndex
                    intentions={[intention()]}
                    filters={{ status: 'paused', q: null }}
                />,
            );

            expect(screen.getByRole('link', { name: 'paused' })).toHaveClass(
                'py-chip',
                'is-active',
            );
            expect(
                screen.getByRole('link', { name: 'active' }),
            ).not.toHaveClass('is-active');
            expect(screen.getByRole('link', { name: 'All' })).not.toHaveClass(
                'is-active',
            );
        });

        it('marks "All" active when no status filter is set', () => {
            render(
                <LoopsIndex intentions={[intention()]} filters={noFilters} />,
            );

            expect(screen.getByRole('link', { name: 'All' })).toHaveClass(
                'py-chip',
                'is-active',
            );
        });
    });

    describe('the card', () => {
        /**
         * The colour is never decoration. The card's border and the underlined
         * word in the chain are the same stage, taken from the running
         * strategy's intervention point — so a glance at the border and a read
         * of the chain can never disagree.
         */
        it('paints the card in the stage its strategy acts on', () => {
            const { container } = render(
                <LoopsIndex
                    intentions={[
                        intention({
                            strategy: strategy({
                                intervention_point: 'craving',
                            }),
                        }),
                    ]}
                    filters={noFilters}
                />,
            );

            const card = container.querySelector('.l-card') as HTMLElement;

            expect(card.style.getPropertyValue('--accent-line')).toBe(
                'var(--craving)',
            );
            expect(card.querySelector('.l-chain b')).toHaveTextContent(
                /craving/i,
            );
            expect(card.querySelector('.l-chain b')).toHaveAttribute(
                'data-stage',
                'craving',
            );
        });

        /**
         * A loop with no running experiment has no stage to point at. Picking
         * one anyway would be a claim the record does not make, so the card
         * takes the plain border and the chain underlines nothing.
         */
        it('gives a loop with no experiment no accent at all', () => {
            const { container } = render(
                <LoopsIndex
                    intentions={[intention({ strategy: null })]}
                    filters={noFilters}
                />,
            );

            const card = container.querySelector('.l-card') as HTMLElement;

            expect(card.style.getPropertyValue('--accent-line')).toBe('');
            expect(card.querySelector('.l-chain b')).toBeNull();
        });

        /**
         * A paused loop is not a worse active one. The two are grouped under
         * headings that say which is which rather than listed flat, where
         * position alone would imply a ranking.
         */
        /** Same lost-space trap as the filter chip: `l-cardis-quiet` styled nothing. */
        it('draws a loop that is not running back, with a class that parses', () => {
            const { container } = render(
                <LoopsIndex
                    intentions={[intention({ status: 'paused' })]}
                    filters={noFilters}
                />,
            );

            expect(container.querySelector('.l-card')).toHaveClass('is-quiet');
        });

        it('leaves a running loop unmarked', () => {
            const { container } = render(
                <LoopsIndex
                    intentions={[intention({ status: 'active' })]}
                    filters={noFilters}
                />,
            );

            expect(container.querySelector('.l-card')).not.toHaveClass(
                'is-quiet',
            );
        });

        /** A loop with only skips has been logged. It has decided nothing. */
        it('does not say that nothing was logged when nothing was decided', () => {
            render(
                <LoopsIndex intentions={[intention()]} filters={noFilters} />,
            );

            expect(
                screen.getByRole('link', { name: /the record for/i }),
            ).toHaveTextContent('The record · nothing decided yet');
        });

        it('groups what is running apart from what is not', () => {
            render(
                <LoopsIndex
                    intentions={[
                        intention({ id: 1, status: 'active' }),
                        intention({
                            id: 2,
                            status: 'paused',
                            title: 'Weigh in',
                        }),
                    ]}
                    filters={noFilters}
                />,
            );

            expect(screen.getByText('Running now')).toBeInTheDocument();
            expect(screen.getByText('Not running')).toBeInTheDocument();
        });

        it('omits the "not running" heading when everything is running', () => {
            render(
                <LoopsIndex
                    intentions={[intention({ status: 'active' })]}
                    filters={noFilters}
                />,
            );

            expect(screen.getByText('Running now')).toBeInTheDocument();
            expect(screen.queryByText('Not running')).not.toBeInTheDocument();
        });
    });

    describe('empty vs filtered-empty states', () => {
        /**
         * A brand-new user with zero loops and a user whose filters happen to
         * match nothing are told materially different things: onboarding copy
         * for the former, "clear your filters" for the latter. Showing either
         * to the wrong audience is wrong.
         */
        it('shows onboarding copy for a genuinely empty account', () => {
            render(<LoopsIndex intentions={[]} filters={noFilters} />);

            expect(screen.getByText('No loops yet')).toBeInTheDocument();
            expect(
                screen.queryByText('No loops match that.'),
            ).not.toBeInTheDocument();
        });

        it('shows "no matches" copy when a status filter excludes everything', () => {
            render(
                <LoopsIndex
                    intentions={[]}
                    filters={{ status: 'archived', q: null }}
                />,
            );

            expect(
                screen.getByText('No loops match that.'),
            ).toBeInTheDocument();
            expect(screen.queryByText('No loops yet')).not.toBeInTheDocument();
        });

        it('shows "no matches" copy when a search excludes everything', () => {
            render(
                <LoopsIndex
                    intentions={[]}
                    filters={{ status: null, q: 'nothing matches this' }}
                />,
            );

            expect(
                screen.getByText('No loops match that.'),
            ).toBeInTheDocument();
            expect(screen.queryByText('No loops yet')).not.toBeInTheDocument();
        });

        /**
         * The blind first-run walkthrough dead-ended here: the empty state named
         * a connector it never linked and the app offered no other way in.
         */
        it('offers to create the first loop in the app', () => {
            render(<LoopsIndex intentions={[]} filters={noFilters} />);

            expect(
                screen.getByRole('link', { name: 'Create your first loop' }),
            ).toHaveAttribute('href', '/loops/create');
            expect(
                screen.getByRole('link', { name: 'PatYourSelf connector' }),
            ).toHaveAttribute('href', '/settings/claude');
        });

        it('does not offer the first-loop prompt when filters match nothing', () => {
            render(
                <LoopsIndex
                    intentions={[]}
                    filters={{ status: 'archived', q: null }}
                />,
            );

            expect(
                screen.queryByRole('link', { name: 'Create your first loop' }),
            ).not.toBeInTheDocument();
        });
    });

    describe('new loop', () => {
        it('always offers a new loop from the header', () => {
            render(
                <LoopsIndex intentions={[intention()]} filters={noFilters} />,
            );

            expect(
                screen.getByRole('link', { name: 'New loop' }),
            ).toHaveAttribute('href', '/loops/create');
        });

        /**
         * The heading, the count and the button need more than 360px between
         * them, and none of the three can shrink. Kept on one line they push
         * the button off the edge of a small phone.
         */
        it('lets the header take a second line on a narrow phone', () => {
            render(
                <LoopsIndex intentions={[intention()]} filters={noFilters} />,
            );

            expect(
                screen
                    .getByRole('heading', { name: 'Loops' })
                    .closest('.t-head'),
            ).toHaveClass('flex-wrap');
        });
    });
});
