import { describe, expect, it } from 'vitest';

import { PAGES, resolvePage } from './resolve-page';

describe('resolvePage', () => {
    // Tests sit beside the pages they cover, and Inertia's own default glob is
    // `./pages/**/*.tsx` — which made every one of them, and the testing
    // library behind them, a chunk in the production build.
    it('never offers a test file as a page', () => {
        const tests = Object.keys(PAGES).filter((path) =>
            path.includes('.test.'),
        );

        expect(tests).toEqual([]);
    });

    it('still finds the pages themselves', () => {
        expect(Object.keys(PAGES)).toEqual(
            expect.arrayContaining([
                './pages/dashboard.tsx',
                './pages/loops/index.tsx',
                './pages/auth/login.tsx',
            ]),
        );
    });

    it('resolves a page by its Inertia name', async () => {
        const page = await resolvePage('dashboard');

        expect(typeof page).toBe('function');
    });

    it('says which page it could not find', async () => {
        await expect(resolvePage('dashboard.test')).rejects.toThrow(
            'Page not found: dashboard.test',
        );
    });
});
