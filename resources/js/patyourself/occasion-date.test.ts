import { afterEach, describe, expect, it, vi } from 'vitest';

import { formatOccasionDay } from './occasion-date';

afterEach(() => {
    vi.restoreAllMocks();
});

describe('formatOccasionDay', () => {
    it('keeps the day the server sent, whatever its offset', () => {
        expect(formatOccasionDay('2026-12-31T23:30:00-08:00')).toMatch(
            /31 Dec/,
        );
    });

    /**
     * The server renders the page first and the browser again. Left to their
     * own locales one writes "Dec 31" and the other "31 Dec", and React reports
     * the page as broken.
     */
    it('does not leave the format to whoever is rendering', () => {
        const format = vi.spyOn(Date.prototype, 'toLocaleDateString');

        formatOccasionDay('2026-12-31T09:00:00+00:00');

        expect(format).toHaveBeenCalledWith('en-GB', expect.anything());
    });
});
