<?php

namespace App\Concerns;

use App\Models\Exercise;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * What an exercise of your own may be, asked the same way by the two web forms
 * and by Claude's tool.
 */
trait OwnExerciseRules
{
    /**
     * @return array<string, array<int, ValidationRule|\Stringable|string>>
     */
    protected function ownExerciseRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'equipment' => ['nullable', 'string', Rule::in(Exercise::EQUIPMENT)],
        ];
    }
}
