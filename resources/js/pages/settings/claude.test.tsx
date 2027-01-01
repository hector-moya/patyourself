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

    it('says so and selects the URL when the clipboard refuses', async () => {
        const user = userEvent.setup();
        vi.spyOn(navigator.clipboard, 'writeText').mockRejectedValue(
            new DOMException('Document is not focused.', 'NotAllowedError'),
        );

        render(<Claude />);
        await user.click(screen.getByRole('button', { name: 'Copy' }));

        expect(screen.getByRole('status')).toHaveTextContent(
            /browser blocked copying/i,
        );
        expect(screen.queryByRole('button', { name: 'Copied' })).toBeNull();

        const input = screen.getByLabelText('Server URL') as HTMLInputElement;

        expect(input.selectionStart).toBe(0);
        expect(input.selectionEnd).toBe(input.value.length);
    });

    it('says the connector is optional', () => {
        render(<Claude />);

        expect(
            screen.getByText(/connecting claude is optional/i),
        ).toBeInTheDocument();
    });
});
