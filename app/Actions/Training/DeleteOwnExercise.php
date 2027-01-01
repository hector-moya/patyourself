<?php

namespace App\Actions\Training;

use App\Models\Exercise;
use App\Services\Training\ExerciseInUseException;

/**
 * Deletes an exercise someone added themselves, while nothing depends on it.
 *
 * The foreign keys on `action_exercises` and `performed_sets` already refuse
 * to let a name take history with it. Asking first is what turns that refusal
 * into a sentence instead of a database error.
 */
final readonly class DeleteOwnExercise
{
    /**
     * @throws ExerciseInUseException
     */
    public function handle(Exercise $exercise): void
    {
        if ($exercise->inUse()) {
            throw new ExerciseInUseException;
        }

        $exercise->delete();
    }
}
