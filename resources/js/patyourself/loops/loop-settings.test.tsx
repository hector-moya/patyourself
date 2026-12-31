import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it } from 'vitest';

import type { IntentionData } from '@/patyourself/types';

import { LoopSettings } from './loop-settings';

function intention(overrides: Partial<IntentionData> = {}): IntentionData {
    return {
        id: 4,
        title: 'Evening snacking',
        type: 'break',
        status: 'active',
        workflow: null,
        cue: 'The show ends',
        craving: 'Something crunchy',
        response: 'Open the pantry',
        reward: 'A small treat',
        description: 'Only on weeknights',
        metadata: null,
        created_at: null,
        updated_at: null,
        strategy: null,
        active_action: null,
        ...overrides,
    };
}

function renderSettings(overrides: Partial<IntentionData> = {}) {
    return render(
        <LoopSettings
            intention={intention(overrides)}
            workflows={[]}
            endableExperiment={undefined}
            canStartNext={false}
            actionCount={0}
            currentCadence={null}
        />,
    );
}

/** The status a one-button form would send, read off its hidden field. */
function statusSentBy(name: RegExp): string | null | undefined {
    return screen
        .getByRole('button', { name })
        .closest('form')
        ?.querySelector('input[name="status"]')
        ?.getAttribute('value');
}

describe('LoopSettings', () => {
    describe('editing the loop', () => {
        it('opens on what the loop already says', async () => {
            renderSettings();

            expect(screen.queryByLabelText('Name')).not.toBeInTheDocument();

            await userEvent.click(
                screen.getByRole('button', { name: /edit this loop/i }),
            );

            expect(screen.getByLabelText('Name')).toHaveValue(
                'Evening snacking',
            );
            expect(screen.getByLabelText(/description/i)).toHaveValue(
                'Only on weeknights',
            );
            expect(screen.getByLabelText(/break/i)).toBeChecked();
            expect(screen.getByLabelText('Cue')).toHaveValue('The show ends');
            expect(screen.getByLabelText('Craving')).toHaveValue(
                'Something crunchy',
            );
            expect(screen.getByLabelText('Response')).toHaveValue(
                'Open the pantry',
            );
            expect(screen.getByLabelText('Reward')).toHaveValue(
                'A small treat',
            );
        });

        /**
         * Status and workflow have their own controls. Sending them from here
         * too would let a form opened yesterday un-pause a loop today.
         */
        it('sends the loop’s own words and nothing else', async () => {
            renderSettings();
            await userEvent.click(
                screen.getByRole('button', { name: /edit this loop/i }),
            );

            const form = screen.getByLabelText('Name').closest('form')!;

            expect(form).toHaveAttribute('action', '/loops/4?_method=PUT');
            expect([...new FormData(form).keys()].sort()).toEqual([
                'craving',
                'cue',
                'description',
                'response',
                'reward',
                'title',
                'type',
            ]);
        });

        it('closes without saving on cancel', async () => {
            renderSettings();
            await userEvent.click(
                screen.getByRole('button', { name: /edit this loop/i }),
            );
            await userEvent.click(
                screen.getByRole('button', { name: /cancel/i }),
            );

            expect(screen.queryByLabelText('Name')).not.toBeInTheDocument();
        });
    });

    describe('stopping the loop', () => {
        it('offers to pause or archive a running loop, and says what each does', () => {
            renderSettings();

            expect(statusSentBy(/pause/i)).toBe('paused');
            expect(statusSentBy(/archive/i)).toBe('archived');

            const section = within(screen.getByTestId('stop-loop'));
            expect(section.getByText(/activate it again/i)).toBeInTheDocument();
            expect(
                section.getByText(/nothing is deleted/i),
            ).toBeInTheDocument();
        });

        it('offers only to archive a paused loop', () => {
            renderSettings({ status: 'paused' });

            expect(
                screen.queryByRole('button', { name: /pause/i }),
            ).not.toBeInTheDocument();
            expect(statusSentBy(/archive/i)).toBe('archived');
        });

        it('offers neither once the loop is archived', () => {
            renderSettings({ status: 'archived' });

            expect(screen.queryByTestId('stop-loop')).not.toBeInTheDocument();
        });
    });
});
