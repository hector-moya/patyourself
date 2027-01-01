<?php

namespace App\Actions\Training;

use App\Models\PerformedSet;

/**
 * Puts right what was typed for one set. Its place in the session is not part
 * of the correction, so `set_number` stays as {@see RecordSet} wrote it.
 *
 * A null weight is body weight, exactly as it is when a set is first recorded.
 */
final readonly class CorrectSet
{
    public function handle(PerformedSet $set, int $reps, ?float $weight): PerformedSet
    {
        $set->update(['reps' => $reps, 'weight' => $weight]);

        return $set;
    }
}
