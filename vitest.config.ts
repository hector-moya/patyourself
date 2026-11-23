import { resolve } from 'node:path';
import react from '@vitejs/plugin-react';
import { defineConfig } from 'vitest/config';

/**
 * Pin the locale the tests format dates in. `toLocaleDateString(undefined, …)`
 * follows the machine's default locale, which Node reads from LANG once at
 * startup — so the same suite printed "24 Aug" in an en-AU terminal and
 * "Aug 24" in a shell with no LANG, and three date assertions failed only on
 * the second. Set here, before vitest forks its workers, so every worker starts
 * with it.
 */
process.env.LANG = 'en_AU.UTF-8';

/**
 * Component-test config — kept separate from vite.config.ts so the build
 * pipeline (Laravel/Inertia/Tailwind/Wayfinder plugins) stays untouched. Mirrors
 * the `@/` path alias from tsconfig so component imports resolve in tests.
 */
export default defineConfig({
    plugins: [react()],
    resolve: {
        alias: {
            '@': resolve(__dirname, './resources/js'),
        },
    },
    test: {
        environment: 'jsdom',
        globals: true,
        setupFiles: ['./resources/js/test/setup.ts'],
        include: ['resources/js/**/*.test.{ts,tsx}'],
    },
});
