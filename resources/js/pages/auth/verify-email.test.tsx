import type * as InertiaReact from '@inertiajs/react';
import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', async (importOriginal) => {
    const actual = await importOriginal<typeof InertiaReact>();

    return { ...actual, Head: () => null };
});

import VerifyEmail from './verify-email';

describe('VerifyEmail', () => {
    /** The address may be one that was changed since, under Settings. */
    it('does not say the link went to the address used at registration', () => {
        render(<VerifyEmail status="verification-link-sent" />);

        expect(
            screen.getByText(
                'A new verification link has been sent to your email address.',
            ),
        ).toBeInTheDocument();
        expect(screen.queryByText(/registration/i)).toBeNull();
    });
});
