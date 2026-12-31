import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import type { LoopProgressCard } from '@/patyourself/types';

import { ProgressCard } from './progress-card';

function card(overrides: Partial<LoopProgressCard> = {}): LoopProgressCard {
    return {
        id: 3,
        title: 'Morning walk',
        type: 'build',
        version: 2,
        day_of_experiment: 22,
        streak: { outcome: 'failed', length: 1 },
        completion_rate: 82,
        totals: { completed: 14, failed: 3, skipped: 0 },
        recent: ['completed', 'failed'],
        previous_version: null,
        last_logged_at: '2026-06-22T07:00:00Z',
        summary_excerpt: null,
        ...overrides,
    };
}

describe('ProgressCard', () => {
    /**
     * The version before it was replaced with nothing decided, so there is no
     * rate to set this one against. That does not make this one the first: the
     * line above it says "v2".
     */
    it('does not call a later version the first one', () => {
        render(<ProgressCard loop={card({ version: 2 })} />);

        expect(screen.queryByText(/first version/i)).toBeNull();
        expect(
            screen.getByText(/no result from an earlier version to compare/i),
        ).toBeInTheDocument();
    });

    it('still says so of the version that is the first', () => {
        render(<ProgressCard loop={card({ version: 1 })} />);

        expect(
            screen.getByText(/first version · nothing to compare against yet/i),
        ).toBeInTheDocument();
    });
});
