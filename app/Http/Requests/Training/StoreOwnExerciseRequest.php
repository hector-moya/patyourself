<?php

namespace App\Http\Requests\Training;

use App\Concerns\FormMessages;
use App\Concerns\OwnExerciseRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validating an exercise of your own together with the routine row it is for.
 *
 * The targets follow {@see StoreRoutineExerciseRequest}: the row that results
 * is the same kind of row, whichever way its exercise was found.
 */
class StoreOwnExerciseRequest extends FormRequest
{
    use FormMessages;
    use OwnExerciseRules;

    public function authorize(): bool
    {
        return true; // ownership is enforced in the controller via the ActionPolicy
    }

    /**
     * @return array<string, array<int, ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        return [
            ...$this->ownExerciseRules(),
            'target_sets' => ['required', 'integer', 'min:1'],
            'target_reps' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->ownExerciseMessages(),
            ...$this->targetMessages(),
        ];
    }
}
