<?php

namespace App\Services\Training;

use RuntimeException;

/**
 * Raised when deleting an exercise would take it out of a routine or out of a
 * session already recorded.
 */
class ExerciseInUseException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('It was not deleted: a routine uses it or a session has sets on it.');
    }
}
