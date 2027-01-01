<?php

namespace App\Http\Requests\Training;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a correction to a set already recorded. The same two rules as
 * {@see StorePerformedSetRequest}, and no exercise: a set cannot be moved from
 * one movement to another.
 */
class UpdatePerformedSetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership of the occasion is enforced in the controller
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return StorePerformedSetRequest::NUMBERS;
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
