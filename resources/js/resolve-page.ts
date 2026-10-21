import type { ComponentType } from 'react';

type PageModule = { default: ComponentType };

/**
 * Every Inertia page, keyed by path, and nothing else under `pages/`.
 *
 * `@inertiajs/vite` injects `import.meta.glob('./pages/**\/*.tsx')` when the app
 * gives no resolver of its own, and it has no exclude option. Tests sit beside
 * the pages they cover, so that glob made all thirteen of them — and the
 * testing library they import — chunks of the production build, built on every
 * deploy for a server that never serves them. Declaring the resolver here is
 * what lets the negative pattern exist; the plugin leaves a `createInertiaApp`
 * that already has one alone.
 */
export const PAGES = import.meta.glob<PageModule>([
    './pages/**/*.tsx',
    '!./pages/**/*.test.tsx',
]);

/** The page component for an Inertia name such as `loops/show`. */
export async function resolvePage(name: string): Promise<ComponentType> {
    const load = PAGES[`./pages/${name}.tsx`];

    if (!load) {
        throw new Error(`Page not found: ${name}`);
    }

    const module = await load();

    return module.default;
}
