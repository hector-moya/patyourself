/**
 * The name and equipment of an exercise a person adds themselves.
 *
 * Asked in the routine picker, when the catalogue has no such movement, and
 * again on the exercise's own history page to correct it. Nothing else is
 * asked, because nothing else about an exercise is shown when choosing one.
 */
import { Form } from '@inertiajs/react';

import { Button } from '@/patyourself/primitives';
import ownExercise from '@/routes/training/exercises';

const FIELD_CLASS =
    'w-full rounded-md border border-border bg-background px-3 py-2 text-sm';

interface OwnExerciseFieldsProps {
    /** Keeps the field ids apart when several editors share a screen. */
    idPrefix: string;
    name: string;
    equipment: string | null;
    options: string[];
    errors: Partial<Record<'name' | 'equipment', string>>;
}

export function OwnExerciseFields({
    idPrefix,
    name,
    equipment,
    options,
    errors,
}: OwnExerciseFieldsProps) {
    return (
        <>
            <div className="space-y-1">
                <label htmlFor={`${idPrefix}-name`} className="ds-label">
                    Name
                </label>
                <input
                    id={`${idPrefix}-name`}
                    name="name"
                    type="text"
                    maxLength={120}
                    autoComplete="off"
                    defaultValue={name}
                    className={FIELD_CLASS}
                />
                {errors.name && (
                    <p className="text-sm text-destructive">{errors.name}</p>
                )}
            </div>

            <div className="space-y-1">
                <label htmlFor={`${idPrefix}-equipment`} className="ds-label">
                    Equipment (optional)
                </label>
                <select
                    id={`${idPrefix}-equipment`}
                    name="equipment"
                    defaultValue={equipment ?? ''}
                    className={FIELD_CLASS}
                >
                    <option value="">Not set</option>
                    {options.map((option) => (
                        <option key={option} value={option}>
                            {sentenceCase(option)}
                        </option>
                    ))}
                </select>
                {errors.equipment && (
                    <p className="text-sm text-destructive">
                        {errors.equipment}
                    </p>
                )}
            </div>
        </>
    );
}

/**
 * Correcting or deleting one, on its own history page. Folded, because the
 * page is for reading what was done and this is the rare errand.
 */
export function OwnExerciseSettings({
    exercise,
    options,
}: {
    exercise: {
        id: number;
        name: string;
        equipment: string | null;
        can_delete: boolean;
    };
    options: string[];
}) {
    return (
        <details data-testid="own-exercise">
            <summary className="ds-label cursor-pointer">
                Edit this exercise
            </summary>

            <div className="space-y-4 pt-3">
                <p className="text-sm text-muted-foreground">
                    You added this one, and only you can see it. Sessions you
                    have already done show the new name too.
                </p>

                <Form
                    {...ownExercise.update.form(exercise.id)}
                    options={{ preserveScroll: true }}
                    className="space-y-3"
                    data-testid="own-exercise-form"
                >
                    {({ processing, errors }) => (
                        <>
                            <OwnExerciseFields
                                idPrefix="own-exercise"
                                name={exercise.name}
                                equipment={exercise.equipment}
                                options={options}
                                errors={errors}
                            />

                            <Button type="submit" disabled={processing}>
                                Save
                            </Button>
                        </>
                    )}
                </Form>

                {exercise.can_delete ? (
                    <Form
                        {...ownExercise.destroy.form(exercise.id)}
                        data-testid="own-exercise-delete"
                    >
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="ghost"
                                size="sm"
                                disabled={processing}
                            >
                                Delete this exercise
                            </Button>
                        )}
                    </Form>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        It stays while a routine uses it or a session has sets
                        on it.
                    </p>
                )}
            </div>
        </details>
    );
}

/** "body only" → "Body only". The catalogue keeps its equipment in lower case. */
export function sentenceCase(text: string): string {
    return text.charAt(0).toUpperCase() + text.slice(1);
}
