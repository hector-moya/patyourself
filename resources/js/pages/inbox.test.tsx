import * as InertiaReact from '@inertiajs/react';
import { fireEvent, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import type { NotificationData } from '@/patyourself/types';

// CoachLayout's <Head> and BottomNav's usePage need Inertia context; stub them.
const page = { url: '/inbox', props: { unread_notifications_count: 1 } };
vi.mock('@inertiajs/react', async (importOriginal) => {
    const actual = await importOriginal<typeof InertiaReact>();

    return { ...actual, Head: () => null, usePage: () => page };
});

import Inbox from './inbox';

function notif(overrides: Partial<NotificationData> = {}): NotificationData {
    return {
        id: 'n1',
        action_id: 5,
        intention_id: 9,
        title: 'Meditate',
        fired_at: '2026-06-15T07:00:00Z',
        read_at: null,
        ...overrides,
    };
}

afterEach(() => {
    vi.restoreAllMocks();
});

describe('Inbox', () => {
    it('renders an unread cue with its title and an unread marker', () => {
        render(<Inbox notifications={[notif()]} />);

        expect(screen.getByText(/Meditate/)).toBeInTheDocument();
        expect(screen.getByTestId('unread-dot')).toBeInTheDocument();
    });

    it('renders a read cue without an unread marker', () => {
        render(
            <Inbox
                notifications={[notif({ read_at: '2026-06-15T08:00:00Z' })]}
            />,
        );

        expect(screen.getByText(/Meditate/)).toBeInTheDocument();
        expect(screen.queryByTestId('unread-dot')).not.toBeInTheDocument();
    });

    it('shows an empty state when there are no cues', () => {
        render(<Inbox notifications={[]} />);

        expect(screen.getByText(/no cues yet/i)).toBeInTheDocument();
    });

    it('marks all read via the inbox endpoint', async () => {
        const patch = vi
            .spyOn(InertiaReact.router, 'patch')
            .mockImplementation(() => {});
        render(<Inbox notifications={[notif()]} />);

        await userEvent.click(screen.getByText(/mark all read/i));

        expect(patch.mock.calls[0][0]).toBe('/inbox/read-all');
    });

    it('marks an unread cue read when it is tapped', async () => {
        vi.spyOn(InertiaReact.router, 'visit').mockImplementation(() => {});
        const patch = vi
            .spyOn(InertiaReact.router, 'patch')
            .mockImplementation(() => {});
        render(<Inbox notifications={[notif()]} />);

        await userEvent.click(screen.getByText(/Meditate/));

        expect(patch.mock.calls[0][0]).toBe('/inbox/n1/read');
    });

    /**
     * Two visits at once and the later answer wins: marking read redirects back
     * to the inbox, so it used to arrive after the loop and replace it.
     */
    it('opens the loop only after the cue has been marked read', async () => {
        const visit = vi
            .spyOn(InertiaReact.router, 'visit')
            .mockImplementation(() => {});
        const patch = vi
            .spyOn(InertiaReact.router, 'patch')
            .mockImplementation(() => {});
        render(<Inbox notifications={[notif()]} />);

        await userEvent.click(screen.getByText(/Meditate/));

        expect(visit).not.toHaveBeenCalled();

        patch.mock.calls[0][2]?.onSuccess?.({} as never);

        expect(visit).toHaveBeenCalledTimes(1);
        expect(visit).toHaveBeenCalledWith('/loops/9');
    });

    /** The browser opens the loop in a new tab; the inbox stays where it is. */
    it('leaves a cmd-click on an unread cue to the browser', () => {
        const visit = vi
            .spyOn(InertiaReact.router, 'visit')
            .mockImplementation(() => {});
        const patch = vi
            .spyOn(InertiaReact.router, 'patch')
            .mockImplementation(() => {});
        render(<Inbox notifications={[notif()]} />);

        let leftToBrowser = false;
        const observe = (event: MouseEvent) => {
            leftToBrowser = !event.defaultPrevented;
            event.preventDefault();
        };
        window.addEventListener('click', observe, { once: true });

        fireEvent.click(screen.getByRole('link', { name: /Meditate/ }), {
            metaKey: true,
        });

        expect(leftToBrowser).toBe(true);
        expect(patch).toHaveBeenCalledTimes(1);

        patch.mock.calls[0][2]?.onSuccess?.({} as never);

        expect(visit).not.toHaveBeenCalled();
    });

    it('does not fire a read request when a read cue is tapped', async () => {
        vi.spyOn(InertiaReact.router, 'visit').mockImplementation(() => {});
        const patch = vi
            .spyOn(InertiaReact.router, 'patch')
            .mockImplementation(() => {});
        render(
            <Inbox
                notifications={[notif({ read_at: '2026-06-15T08:00:00Z' })]}
            />,
        );

        await userEvent.click(screen.getByText(/Meditate/));

        expect(patch).not.toHaveBeenCalled();
    });

    it('renders a strategy_revised cue with its new approach and links to the loop', () => {
        render(
            <Inbox
                notifications={[
                    notif({
                        id: 'n-rev',
                        type: 'strategy_revised',
                        action_id: null,
                        intention_id: 7,
                        title: 'Morning run',
                        fired_at: null,
                        change_reason: 'stacked_on_success',
                        approach: 'Run 25 minutes after coffee.',
                    }),
                ]}
            />,
        );

        expect(screen.getByText(/plan updated/i)).toBeInTheDocument();
        expect(
            screen.getByText('Run 25 minutes after coffee.'),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('link', { name: /morning run/i }),
        ).toHaveAttribute('href', '/loops/7');
    });

    it('still renders a cue with no type as a due cue', () => {
        render(<Inbox notifications={[notif()]} />);

        expect(screen.getByText(/due now/i)).toBeInTheDocument();
    });
});
