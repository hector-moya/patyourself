import { useSyncExternalStore } from 'react';

const never = () => () => {};

/**
 * False while the server renders the page and while the browser takes that
 * markup over; true from then on, and from the first render when a page is
 * reached by navigating.
 *
 * For a screen that is a function of the reader's own clock. The server has no
 * way to know it, and anything it guesses is markup the browser disagrees with.
 */
export function useHydrated(): boolean {
    return useSyncExternalStore(
        never,
        () => true,
        () => false,
    );
}
