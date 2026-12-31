import type * as InertiaReact from '@inertiajs/react';
import { fireEvent, render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

/**
 * Chrome reports `Asia/Calcutta` for India, and the page reads the browser's
 * zone as it loads, so the answer has to be in place before the import below.
 */
vi.hoisted(() => {
    const original = Intl.DateTimeFormat.prototype.resolvedOptions;

    Intl.DateTimeFormat.prototype.resolvedOptions = function () {
        return { ...original.call(this), timeZone: 'Asia/Calcutta' };
    };
});

vi.mock('@inertiajs/react', async (importOriginal) => {
    const actual = await importOriginal<typeof InertiaReact>();

    return {
        ...actual,
        Head: () => null,
        Form: ({
            children,
        }: {
            children: (bag: {
                processing: boolean;
                errors: Record<string, string>;
            }) => ReactNode;
        }) => <form>{children({ processing: false, errors: {} })}</form>,
    };
});

import Timezone from './timezone';

function renderScreen(timezone: string, timezones: string[]) {
    render(
        <Timezone
            timezone={timezone}
            timezones={timezones}
            modernNames={{ 'Asia/Calcutta': 'Asia/Kolkata' }}
        />,
    );
}

describe('Timezone settings', () => {
    it('picks the option an old browser name means', () => {
        renderScreen('UTC', ['Africa/Abidjan', 'Asia/Kolkata', 'UTC']);

        expect(
            screen.getByText(/reports your timezone as\s+Asia\/Kolkata/),
        ).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: 'Use this' }));

        expect(screen.getByLabelText('Timezone')).toHaveValue('Asia/Kolkata');
    });

    it.each(['Asia/Kolkata', 'Asia/Calcutta'])(
        'offers nothing when %s is already chosen',
        (stored) => {
            renderScreen(stored, ['Africa/Abidjan', stored, 'UTC']);

            expect(
                screen.queryByRole('button', { name: 'Use this' }),
            ).not.toBeInTheDocument();
        },
    );

    /** A <select> given a value it has no option for shows its first one. */
    it('offers nothing when the list has no option for the browser', () => {
        renderScreen('UTC', ['Africa/Abidjan', 'UTC']);

        expect(
            screen.queryByRole('button', { name: 'Use this' }),
        ).not.toBeInTheDocument();
    });
});
