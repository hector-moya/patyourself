<?php

namespace App\Http\Requests\Training;

use App\Actions\Training\RecordSet;
use App\Models\Exercise;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates one set being recorded against an occasion. Ownership of the
 * occasion itself is enforced in the controller via
 * `Gate::authorize('log', $occurrence)`; this only checks that the exercise
 * named is one the user is allowed to see, and that the set itself means
 * something.
 *
 * `reps` is required and `weight` is nullable — the spec's Error handling:
 * "a set with reps but no weight is valid (body weight); a set with neither
 * is not recorded" reduces to that one rule once weight is nullable, since a
 * payload naming neither is refused here for lacking `reps` before it ever
 * reaches {@see RecordSet}.
 */
class StorePerformedSetRequest extends FormRequest
{
    /**
     * What a set may hold. The upper limits are the columns' own: past them
     * MySQL refuses the row, which SQLite does not, so a slipped digit would be
     * a server error in production and nothing at all here.
     *
     * @var array<string, array<int, string>>
     */
    public const NUMBERS = [
        'reps' => ['required', 'integer', 'min:1', 'max:9999'],
        'weight' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
    ];

    public function authorize(): bool
    {
        return true; // ownership of the occasion is enforced in the controller
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'exercise_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! Exercise::query()->availableTo($this->user())->whereKey($value)->exists()) {
                        $fail('That exercise is not in your catalogue.');
                    }
                },
            ],
            ...self::NUMBERS,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reps.required' => __('Enter the reps.'),
        ];
    }
}
