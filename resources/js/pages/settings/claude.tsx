import { Head } from '@inertiajs/react';
import { useRef, useState } from 'react';
import Heading from '@/components/heading';
import { edit as editClaude } from '@/routes/claude';

/** What the connector lets Claude do, in the words a person would use. */
const CAPABILITIES = [
    'Draft a new loop with you, then save it here',
    'Read your loops, what is due today and what you have logged',
    'Log an outcome, a note or a reflection',
    'Start the next experiment, or give the current one a verdict',
];

/**
 * How to connect Claude to PatYourSelf.
 *
 * The other screens mention "the PatYourSelf connector" and this is where that
 * name is explained. The server URL is built from the page's own origin: it is
 * the address the person is already on, so it cannot point at the wrong host.
 */
export default function Claude() {
    const serverUrl = `${window.location.origin}/mcp`;
    const [copyState, setCopyState] = useState<'idle' | 'copied' | 'failed'>(
        'idle',
    );
    const urlInput = useRef<HTMLInputElement>(null);

    /**
     * The clipboard can refuse — permissions, an unfocused window, an insecure
     * origin. Then the address is selected instead, so a keyboard copy still
     * works, and the person is told rather than left with a button that did
     * nothing.
     */
    const copy = async () => {
        try {
            await navigator.clipboard.writeText(serverUrl);
            setCopyState('copied');
        } catch {
            urlInput.current?.select();
            setCopyState('failed');
        }
    };

    return (
        <>
            <Head title="Claude connector" />

            <h1 className="sr-only">Claude connector</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Claude connector"
                    description="Talk a loop through with Claude, and keep the record here"
                />

                <p className="text-sm text-muted-foreground">
                    Everything in PatYourSelf works on its own. Connecting
                    Claude is optional: it lets you think a habit through in a
                    conversation, and Claude writes what you agree on into this
                    notebook.
                </p>

                <div className="space-y-2">
                    <label htmlFor="mcp-url" className="ds-label">
                        Server URL
                    </label>
                    <div className="flex gap-2">
                        <input
                            id="mcp-url"
                            ref={urlInput}
                            readOnly
                            value={serverUrl}
                            onFocus={(event) => event.target.select()}
                            className="w-full rounded-md border border-border bg-background px-3 py-2 font-mono text-sm"
                        />
                        <button
                            type="button"
                            onClick={copy}
                            className="inline-flex shrink-0 items-center rounded-md border border-border px-4 py-2 text-sm text-foreground transition-colors hover:bg-muted"
                        >
                            {copyState === 'copied' ? 'Copied' : 'Copy'}
                        </button>
                    </div>
                    {copyState === 'failed' && (
                        <p
                            role="status"
                            className="text-sm text-muted-foreground"
                        >
                            Your browser blocked copying. The address is
                            selected — copy it with ⌘C or Ctrl+C.
                        </p>
                    )}
                </div>

                <section className="space-y-2">
                    <h2 className="ds-label">Adding it to Claude</h2>
                    <ol className="list-decimal space-y-1 pl-5 text-sm text-muted-foreground">
                        <li>
                            In Claude (claude.ai or the desktop app), open
                            Customize → Connectors.
                        </li>
                        <li>Click “+ Add”, then “Add custom connector”.</li>
                        <li>
                            Name it PatYourSelf, paste the server URL above and
                            click “Continue”.
                        </li>
                        <li>
                            Keep sign-in on, and for the OAuth client choose
                            “Register automatically”.
                        </li>
                        <li>
                            Claude sends you back here to sign in and approve
                            access. Approve it, and the connector is ready.
                        </li>
                        <li>
                            In a chat, turn it on from the “+” button →
                            Connectors.
                        </li>
                    </ol>
                    <p className="text-sm text-muted-foreground">
                        Claude reaches the server from the internet, so this
                        only works on the public address of PatYourSelf — not on
                        a copy running on your own machine.
                    </p>
                </section>

                <section className="space-y-2">
                    <h2 className="ds-label">What Claude can do with it</h2>
                    <ul className="list-disc space-y-1 pl-5 text-sm text-muted-foreground">
                        {CAPABILITIES.map((capability) => (
                            <li key={capability}>{capability}</li>
                        ))}
                    </ul>
                </section>

                <p className="text-sm text-muted-foreground">
                    A loop Claude drafts arrives paused, so you read it over and
                    activate it yourself.
                </p>
            </div>
        </>
    );
}

Claude.layout = {
    breadcrumbs: [
        {
            title: 'Claude connector',
            href: editClaude(),
        },
    ],
};
