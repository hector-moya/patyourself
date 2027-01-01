/**
 * The name and equipment of an exercise a person adds themselves.
 *
 * Asked in the routine picker, when the catalogue has no such movement, and
 * again on the exercise's own history page to correct it. Nothing else is
 * asked, because nothing else about an exercise is shown when choosing one.
 */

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

/** "body only" → "Body only". The catalogue keeps its equipment in lower case. */
export function sentenceCase(text: string): string {
    return text.charAt(0).toUpperCase() + text.slice(1);
}
