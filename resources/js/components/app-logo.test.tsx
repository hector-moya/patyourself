import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import AppLogo from './app-logo';

describe('AppLogo', () => {
    it('names the app, not the starter kit it was built from', () => {
        render(<AppLogo />);

        // The settings sidebar, the header layout and both auth layouts draw
        // this, so it is the first thing a signed-out visitor reads. It said
        // "Laravel Starter Kit" for the app's whole life.
        expect(screen.getByText('patyourself')).toBeInTheDocument();
        expect(screen.queryByText(/starter kit/i)).not.toBeInTheDocument();
    });
});
