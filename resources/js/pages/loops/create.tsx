import { Form, Link } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';

import { store } from '@/actions/App/Http/Controllers/IntentionController';
import CoachLayout from '@/layouts/coach-layout';
import { BottomNav } from '@/patyourself/bottom-nav';
import { RECURRENCES } from '@/patyourself/loops/recurrences';
import { Button } from '@/patyourself/primitives';
import { SectionHeading } from '@/patyourself/strategy-timeline';

const FIELD_CLASS =
    'w-full rounded-md border border-border bg-background px-3 py-2 text-sm';

/**
 * The chain, in order, each stage with the line the landing page uses for it,
 * so the words a person read before signing up are the words they fill in.
 */
const STAGES = [
    {
        name: 'cue',
        label: 'Cue',
        hint: 'The signal that starts it — coffee at 7am, keys in the bowl.',
    },
    {
        name: 'craving',
        label: 'Craving',
        hint: 'The pull behind it. What you actually want.',
    },
    {
        name: 'response',
        label: 'Response',
        hint: 'The action itself — what you do when the cue lands.',
    },
    {
        name: 'reward',
        label: 'Reward',
        hint: 'The payoff. What you get out of it.',
    },
] as const;

/**
 * A new loop, written by hand: the chain, and the first experiment run on it.
 *
 * The first experiment is not optional here even though the endpoint allows a
 * bare chain. A loop without a strategy version can never carry an action, so
 * it could never be logged against — it would be a loop in name only. The
 * first action is optional: it can be added from the loop page afterwards.
 */
export default function LoopsCreate() {
    const [withAction, setWithAction] = useState(true);
    const [kind, setKind] = useState<'clock' | 'anchored'>('clock');

    const back = (
        <Link
            href="/loops"
            className="-ml-1 flex size-8 items-center justify-center rounded-md text-muted-foreground hover:text-foreground"
            aria-label="Back to loops"
        >
            <ChevronLeft className="size-5" />
        </Link>
    );

    return (
        <CoachLayout
            title="New loop"
            headerLeading={back}
            bottomNav={<BottomNav />}
        >
            <Form {...store.form()} className="flex flex-col gap-8">
                {({ processing, errors }) => (
                    <>
                        <p className="text-sm text-muted-foreground">
                            Every habit is a loop — cue, craving, response,
                            reward. Write down the one you want to change, then
                            the first thing you will try on it.
                        </p>

                        <section className="flex flex-col gap-4">
                            <SectionHeading>The loop</SectionHeading>

                            <Field
                                id="title"
                                label="What do you call it?"
                                error={errors.title}
                            >
                                <input
                                    id="title"
                                    name="title"
                                    required
                                    maxLength={255}
                                    placeholder="Evening snacking"
                                    className={FIELD_CLASS}
                                />
                            </Field>

                            <fieldset className="space-y-2">
                                <legend className="ds-label">
                                    Are you building it or breaking it?
                                </legend>
                                <label className="flex items-center gap-3 text-sm">
                                    <input
                                        type="radio"
                                        name="type"
                                        value="build"
                                        defaultChecked
                                    />
                                    Build — a habit I want more of
                                </label>
                                <label className="flex items-center gap-3 text-sm">
                                    <input
                                        type="radio"
                                        name="type"
                                        value="break"
                                    />
                                    Break — a habit I want less of
                                </label>
                                <FieldError message={errors.type} />
                            </fieldset>
                        </section>

                        <section className="flex flex-col gap-4">
                            <SectionHeading>The chain</SectionHeading>

                            {STAGES.map((stage) => (
                                <Field
                                    key={stage.name}
                                    id={stage.name}
                                    label={stage.label}
                                    hint={stage.hint}
                                    error={errors[stage.name]}
                                >
                                    <textarea
                                        id={stage.name}
                                        name={stage.name}
                                        required
                                        rows={2}
                                        maxLength={2000}
                                        className={FIELD_CLASS}
                                    />
                                </Field>
                            ))}
                        </section>

                        <section className="flex flex-col gap-4">
                            <SectionHeading>
                                The first experiment
                            </SectionHeading>

                            <Field
                                id="intervention_point"
                                label="Where in the chain will you intervene?"
                                error={errors['strategy.intervention_point']}
                            >
                                <select
                                    id="intervention_point"
                                    name="strategy[intervention_point]"
                                    defaultValue="cue"
                                    className={FIELD_CLASS}
                                >
                                    {STAGES.map((stage) => (
                                        <option
                                            key={stage.name}
                                            value={stage.name}
                                        >
                                            {stage.label}
                                        </option>
                                    ))}
                                </select>
                            </Field>

                            <Field
                                id="approach"
                                label="What will you try?"
                                hint="Small enough to take two minutes."
                                error={errors['strategy.approach']}
                            >
                                <textarea
                                    id="approach"
                                    name="strategy[approach]"
                                    required
                                    rows={2}
                                    maxLength={2000}
                                    className={FIELD_CLASS}
                                />
                            </Field>

                            <Field
                                id="rationale"
                                label="Why you think it will work (optional)"
                                error={errors['strategy.rationale']}
                            >
                                <textarea
                                    id="rationale"
                                    name="strategy[rationale]"
                                    rows={2}
                                    maxLength={2000}
                                    className={FIELD_CLASS}
                                />
                            </Field>
                        </section>

                        <section className="flex flex-col gap-4">
                            <SectionHeading>The first action</SectionHeading>

                            <label className="flex items-center gap-3 text-sm">
                                <input
                                    type="checkbox"
                                    checked={withAction}
                                    onChange={(event) =>
                                        setWithAction(event.target.checked)
                                    }
                                />
                                Schedule it now — it shows up on Today when it
                                is due
                            </label>
                            <FieldError message={errors.action} />

                            {withAction && (
                                <div className="flex flex-col gap-4 border-l border-border pl-4">
                                    <Field
                                        id="action_title"
                                        label="What to do"
                                        error={errors['action.title']}
                                    >
                                        <input
                                            id="action_title"
                                            name="action[title]"
                                            required
                                            maxLength={255}
                                            className={FIELD_CLASS}
                                        />
                                    </Field>

                                    <Field id="action_kind" label="When">
                                        <select
                                            id="action_kind"
                                            name="action[kind]"
                                            value={kind}
                                            onChange={(event) =>
                                                setKind(
                                                    event.target.value as
                                                        | 'clock'
                                                        | 'anchored',
                                                )
                                            }
                                            className={FIELD_CLASS}
                                        >
                                            <option value="clock">
                                                At a time
                                            </option>
                                            <option value="anchored">
                                                After something else
                                            </option>
                                        </select>
                                    </Field>

                                    {kind === 'clock' ? (
                                        <div className="flex gap-3">
                                            <Field
                                                id="action_time"
                                                label="Time"
                                                error={errors['action.time']}
                                            >
                                                <input
                                                    id="action_time"
                                                    name="action[time]"
                                                    type="time"
                                                    required
                                                    className={FIELD_CLASS}
                                                />
                                            </Field>
                                            <Field
                                                id="action_recurrence"
                                                label="How often"
                                                error={
                                                    errors['action.recurrence']
                                                }
                                            >
                                                <select
                                                    id="action_recurrence"
                                                    name="action[recurrence]"
                                                    defaultValue="daily"
                                                    className={FIELD_CLASS}
                                                >
                                                    {RECURRENCES.map(
                                                        (recurrence) => (
                                                            <option
                                                                key={
                                                                    recurrence.value
                                                                }
                                                                value={
                                                                    recurrence.value
                                                                }
                                                            >
                                                                {
                                                                    recurrence.label
                                                                }
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                            </Field>
                                        </div>
                                    ) : (
                                        <Field
                                            id="action_anchor"
                                            label="After what"
                                            hint="Hang it off something you already do."
                                            error={errors['action.anchor']}
                                        >
                                            <input
                                                id="action_anchor"
                                                name="action[anchor]"
                                                required
                                                maxLength={255}
                                                placeholder="After I pour my coffee"
                                                className={FIELD_CLASS}
                                            />
                                        </Field>
                                    )}
                                </div>
                            )}
                        </section>

                        <div className="self-start">
                            <Button type="submit" disabled={processing}>
                                Create loop
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </CoachLayout>
    );
}

function Field({
    id,
    label,
    hint,
    error,
    children,
}: {
    id: string;
    label: string;
    hint?: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="space-y-1">
            <label htmlFor={id} className="ds-label">
                {label}
            </label>
            {hint && <p className="text-sm text-muted-foreground">{hint}</p>}
            {children}
            <FieldError message={error} />
        </div>
    );
}

function FieldError({ message }: { message?: string }) {
    return message ? (
        <p className="text-sm text-destructive">{message}</p>
    ) : null;
}
