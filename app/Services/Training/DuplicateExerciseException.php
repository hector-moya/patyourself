<?php

namespace App\Services\Training;

use App\Models\Exercise;
use RuntimeException;

/**
 * Raised when an exercise of someone's own would repeat one they can already
 * see. Carries that one, so the caller can offer it instead of only refusing.
 */
class DuplicateExerciseException extends RuntimeException
{
    public function __construct(public readonly Exercise $existing)
    {
        parent::__construct('That one is already in the catalogue.');
    }
}
