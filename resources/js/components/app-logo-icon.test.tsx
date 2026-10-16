import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { render } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import AppLogoIcon, { BRAND_MARK, brandMarkPath } from './app-logo-icon';

describe('AppLogoIcon', () => {
    it('is Blob, drawn on its grid', () => {
        const { container } = render(<AppLogoIcon />);
        const svg = container.querySelector('svg');

        expect(svg).toHaveAttribute('viewBox', '0 0 12 12');
        expect(svg?.querySelector('path')).toHaveAttribute(
            'd',
            brandMarkPath(),
        );
    });

    it('draws one run per stretch of lit cells, and nothing for an empty one', () => {
        // The eyes are holes in the body, so row 7 is three runs, not one.
        expect(BRAND_MARK[7]).toBe('.##.####.##.');
        expect(brandMarkPath()).toContain('M1 7h2v1h-2z');
        expect(brandMarkPath()).toContain('M4 7h4v1h-4z');
        expect(brandMarkPath()).toContain('M9 7h2v1h-2z');
        expect(brandMarkPath()).not.toContain('M3 7');
    });

    // The static SVGs cannot import the grid, so this is what keeps the tab
    // icon, and the mark on the login screen and the landing page, from
    // drifting away from the in-app one.
    it.each(['favicon.svg', 'patyourself/app-icon.svg'])(
        'is the same Blob %s draws',
        (file) => {
            const svg = readFileSync(
                resolve(__dirname, '../../../public', file),
                'utf8',
            );

            expect(svg).toContain(`d="${brandMarkPath()}"`);
        },
    );
});
