import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', () => ({ Head: () => null }));

import Claude from './claude';

describe('Claude connector settings', () => {
    /**
     * The URL is the page's own origin plus /mcp — the address the person is
     * already on, so it can never name the wrong host.
     */
    it('shows the server URL for the host the page is served from', () => {
        render(<Claude />);

        expect(screen.getByLabelText('Server URL')).toHaveValue(
            `${window.location.origin}/mcp`,
        );
    });

    it('copies the server URL', async () => {
        const user = userEvent.setup();
        const writeText = vi
            .spyOn(navigator.clipboard, 'writeText')
            .mockResolvedValue();

        render(<Claude />);
        await user.click(screen.getByRole('button', { name: 'Copy' }));

        expect(writeText).toHaveBeenCalledWith(`${window.location.origin}/mcp`);
        expect(
            screen.getByRole('button', { name: 'Copied' }),
        ).toBeInTheDocument();
    });

    it('says the connector is optional', () => {
        render(<Claude />);

        expect(
            screen.getByText(/connecting claude is optional/i),
        ).toBeInTheDocument();
    });
});
