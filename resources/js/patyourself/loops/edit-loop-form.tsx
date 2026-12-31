import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { update } from '@/actions/App/Http/Controllers/IntentionController';
import { STAGES } from '@/patyourself/loops/anatomy';
import { Button } from '@/patyourself/primitives';
import type { IntentionData } from '@/patyourself/types';

const FIELD_CLASS =
    'w-full rounded-md border border-border bg-background px-3 py-2 text-sm';

/**
 * Correcting what the loop says: its name, its direction and its chain.
 *
 * The chain as first written is a guess, so changing it is ordinary. Every
 * field is posted on every save; `UpdateIntention` compares them with what is
 * stored and records only the stages that really moved.
 *
 * Status and workflow are left out on purpose. They have their own controls,
 * and posting them from here would let a form opened earlier undo a change made
 * since.
 */
export function EditLoopForm({
    intention,
    onDone,
}: {
    intention: IntentionData;
    onDone: () => void;
}) {
    return (
        <Form
            {...update.form(intention.id)}
            options={{ preserveScroll: true }}
            onSuccess={onDone}
            className="flex flex-col gap-4"
        >
            {({ processing, errors }) => (
                <>
                    <Field id="loop-title" label="Name" error={errors.title}>
                        <input
                            id="loop-title"
                            name="title"
                            required
                            maxLength={255}
                            defaultValue={intention.title}
                            className={FIELD_CLASS}
                        />
                    </Field>

                    <Field
                        id="loop-description"
                        label="Description (optional)"
                        error={errors.description}
                    >
                        <textarea
                            id="loop-description"
                            name="description"
                            rows={2}
                            maxLength={2000}
                            defaultValue={intention.description ?? ''}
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
                                defaultChecked={intention.type === 'build'}
                            />
                            Build — a habit I want more of
                        </label>
                        <label className="flex items-center gap-3 text-sm">
                            <input
                                type="radio"
                                name="type"
                                value="break"
                                defaultChecked={intention.type === 'break'}
                            />
                            Break — a habit I want less of
                        </label>
                        {errors.type && (
                            <p className="text-sm text-destructive">
                                {errors.type}
                            </p>
                        )}
                    </fieldset>

                    {STAGES.map((stage) => (
                        <Field
                            key={stage.key}
                            id={`loop-${stage.key}`}
                            label={stage.label}
                            error={errors[stage.key]}
                        >
                            <textarea
                                id={`loop-${stage.key}`}
                                name={stage.key}
                                required
                                rows={2}
                                maxLength={2000}
                                defaultValue={intention[stage.key]}
                                className={FIELD_CLASS}
                            />
                        </Field>
                    ))}

                    <div className="flex items-center gap-2">
                        <Button type="submit" disabled={processing}>
                            Save
                        </Button>
                        <Button variant="ghost" onClick={onDone}>
                            Cancel
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

function Field({
    id,
    label,
    error,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="space-y-1">
            <label htmlFor={id} className="ds-label">
                {label}
            </label>
            {children}
            {error && <p className="text-sm text-destructive">{error}</p>}
        </div>
    );
}
