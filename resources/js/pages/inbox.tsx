import { Link, router } from '@inertiajs/react';
import type { MouseEvent } from 'react';

import CoachLayout from '@/layouts/coach-layout';
import { cn } from '@/lib/utils';
import { BottomNav } from '@/patyourself/bottom-nav';
import { formatOccasionDay } from '@/patyourself/occasion-date';
import type { NotificationData } from '@/patyourself/types';

interface InboxProps {
    notifications: NotificationData[];
}

/**
 * The inbox — delivered cues (notifications raised when the user's actions
 * fired). Unread cues lead with a dot; tapping one marks it read and opens its
 * loop. "Mark all read" clears the lot. Read state drives the bottom-nav badge.
 */
export default function Inbox({ notifications }: InboxProps) {
    const hasUnread = notifications.some(
        (notification) => !notification.read_at,
    );

    return (
        <CoachLayout
            title="Inbox"
            bottomNav={<BottomNav />}
            headerActions={
                hasUnread ? (
                    <button
                        type="button"
                        onClick={() =>
                            router.patch(
                                '/inbox/read-all',
                                {},
                                { preserveScroll: true },
                            )
                        }
                        className="text-xs font-medium text-primary"
                    >
                        Mark all read
                    </button>
                ) : undefined
            }
        >
            {notifications.length === 0 ? (
                <EmptyState />
            ) : (
                <ul className="flex flex-col gap-2">
                    {notifications.map((notification) => (
                        <li key={notification.id}>
                            <InboxItem notification={notification} />
                        </li>
                    ))}
                </ul>
            )}
        </CoachLayout>
    );
}

function InboxItem({ notification }: { notification: NotificationData }) {
    const unread = !notification.read_at;
    const className = cn(
        'flex items-center gap-3 rounded-xl border border-border bg-card p-3 transition-colors',
        !unread && 'opacity-70',
    );

    const isRevision = notification.type === 'strategy_revised';
    const loop = notification.title;
    const name = notification.action_title ?? loop ?? 'Action';

    const content = (
        <>
            {unread && (
                <span
                    data-testid="unread-dot"
                    aria-label="Unread"
                    className="size-2 shrink-0 rounded-full bg-primary"
                />
            )}
            <span className="flex flex-1 flex-col gap-0.5">
                <span
                    className={cn(
                        'text-sm text-foreground',
                        unread && 'font-medium',
                    )}
                >
                    {isRevision
                        ? `${loop ?? 'Your plan'} — plan updated`
                        : notification.fired_today
                          ? `${name} — due now`
                          : name}
                </span>
                {!isRevision && loop !== null && loop !== name && (
                    <span className="text-xs text-muted-foreground">
                        {loop}
                    </span>
                )}
                {isRevision && notification.approach && (
                    <span className="text-xs text-muted-foreground">
                        {notification.approach}
                    </span>
                )}
            </span>
            {!isRevision && (
                <span className="shrink-0 text-xs text-muted-foreground">
                    {formatFiredAt(notification)}
                </span>
            )}
        </>
    );

    // A cue without a loop to open (malformed/legacy payload) renders as a
    // static row rather than a dead link to /loops/.
    if (notification.intention_id === null) {
        return <div className={className}>{content}</div>;
    }

    const href = `/loops/${notification.intention_id}`;

    // Marking read redirects back to the inbox, so it cannot run beside the
    // visit to the loop: whichever answers last is the page left on screen. It
    // goes first and the loop follows. A click the browser handles itself — a
    // new tab, a new window — needs no visit from here.
    const openUnread = (event: MouseEvent) => {
        const opensElsewhere =
            event.metaKey || event.ctrlKey || event.shiftKey || event.altKey;

        if (!opensElsewhere) {
            event.preventDefault();
        }

        router.patch(
            `/inbox/${notification.id}/read`,
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    if (!opensElsewhere) {
                        router.visit(href);
                    }
                },
            },
        );
    };

    return (
        <Link
            href={href}
            onClick={unread ? openUnread : undefined}
            className={cn(
                className,
                'hover:border-foreground/20 hover:bg-accent/40',
            )}
        >
            {content}
        </Link>
    );
}

/**
 * "17:00" today, "Mon 15 Jun, 17:00" before that. Without the day a daily cue
 * reads the same on every row. Taken from the string as sent, which is already
 * on the user's clock.
 */
function formatFiredAt({ fired_at, fired_today }: NotificationData): string {
    if (!fired_at) {
        return '';
    }

    const time = fired_at.slice(11, 16);

    return fired_today ? time : `${formatOccasionDay(fired_at)}, ${time}`;
}

function EmptyState() {
    return (
        <div className="flex flex-col items-center justify-center py-16 text-center">
            <p className="text-sm font-medium text-foreground">No cues yet</p>
            <p className="mt-1 text-xs text-muted-foreground">
                When an action's time arrives, it'll show up here.
            </p>
        </div>
    );
}
