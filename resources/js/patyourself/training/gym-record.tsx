/**
 * The gym workflow's registered recording surface — the way into a workout
 * that `WorkflowRecord` draws on the Today and Catch-up cards.
 *
 * The workout itself is its own set of pages, not something this slot draws
 * inline: this component's whole job is one button that gets the user there,
 * materialising the occasion first when there isn't one yet.
 *
 * With an occurrence already in hand, that is a plain link, which opens the
 * workout where it was left. Without one — a cue-anchored action whose slot
 * does not exist yet — recording has to begin first, which is a write
 * (`training.session.materialise`) and cannot be a plain link. Submitting it
 * lands in the same place, and `onSuccess` reads the occurrence id off that
 * landed page and hands it to the host via `onOccurrenceMaterialised` — see
 * that callback's own docblock in `workflows.ts` for why the host needs it at
 * all.
 *
 * Once the occasion has its outcome there is nothing to start, but the sets are
 * still there to look at or put right, so the button becomes a quiet link to
 * the whole workout.
 */
import { Form, Link } from '@inertiajs/react';

import { Button } from '@/patyourself/primitives';
import type { WorkflowRecordProps } from '@/patyourself/workflows';
import { materialise, resume, show } from '@/routes/training/session';

/** The occurrence id off a landed page's props, or null when it carries none. */
function occurrenceIdFrom(props: Record<string, unknown>): number | null {
    return typeof props.occurrence_id === 'number' ? props.occurrence_id : null;
}

export default function GymRecord({
    occurrenceId,
    actionId,
    recordingStarted = false,
    isLogged = false,
    onOccurrenceMaterialised,
}: WorkflowRecordProps) {
    if (occurrenceId !== null && isLogged) {
        return (
            <Link
                href={show.url(occurrenceId)}
                className="inline-flex min-h-11 items-center text-sm text-foreground underline underline-offset-4"
            >
                See the workout
            </Link>
        );
    }

    if (occurrenceId !== null) {
        return (
            <Link
                href={resume.url(occurrenceId)}
                className="py-btn py-btn--primary py-btn--lg py-btn--full mt-3"
            >
                {recordingStarted ? 'Continue workout' : 'Start workout'}
            </Link>
        );
    }

    return (
        <Form
            action={materialise.url(actionId)}
            method="post"
            onSuccess={(page) => {
                const id = occurrenceIdFrom(page.props);

                if (id !== null) {
                    onOccurrenceMaterialised(id);
                }
            }}
            className="mt-3"
            data-testid="gym-record-begin"
        >
            {({ processing }) => (
                <Button type="submit" size="lg" full disabled={processing}>
                    Start workout
                </Button>
            )}
        </Form>
    );
}
