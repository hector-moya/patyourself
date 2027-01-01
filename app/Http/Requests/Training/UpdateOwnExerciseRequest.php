<?php

namespace App\Http\Requests\Training;

use App\Concerns\FormMessages;
use App\Concerns\OwnExerciseRules;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Validating a correction to an exercise of your own.
 *
 * Ownership is asked here rather than in the controller, unlike its siblings:
 * a controller only runs once the form is valid, so an empty form sent at
 * somebody else's exercise would answer with field errors and confirm it exists.
 */
class UpdateOwnExerciseRequest extends FormRequest
{
    use FormMessages;
    use OwnExerciseRules;

    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('exercise'));
    }

    /**
     * @return array<string, array<int, ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        return $this->ownExerciseRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->ownExerciseMessages();
    }
}
