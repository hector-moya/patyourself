<?php

namespace App\Actions\Training;

use App\Models\PerformedSet;
use Illuminate\Support\Facades\DB;

/**
 * Takes out a set that never happened, and closes the gap it leaves so the
 * session still reads 1, 2, 3.
 *
 * Lowest first, one row at a time: the unique index on (occurrence_id,
 * exercise_id, set_number) is checked per row, and each row moves into the
 * number the one before it has just left. The renumbering is for reading.
 * {@see RecordSet} numbers from the highest rather than from a count, so it
 * does not depend on this having run.
 */
final readonly class RemoveSet
{
    public function handle(PerformedSet $set): void
    {
        DB::transaction(function () use ($set): void {
            $set->delete();

            PerformedSet::query()
                ->where('occurrence_id', $set->occurrence_id)
                ->where('exercise_id', $set->exercise_id)
                ->where('set_number', '>', $set->set_number)
                ->orderBy('set_number')
                ->lockForUpdate()
                ->get()
                ->each(fn (PerformedSet $later): bool => $later->update([
                    'set_number' => $later->set_number - 1,
                ]));
        });
    }
}
