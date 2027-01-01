<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Http\Requests\Training\StorePerformedSetRequest;
use App\Http\Requests\Training\StoreRoutineExerciseRequest;
use App\Models\Exercise;
use App\Models\Occurrence;
use App\Models\PerformedSet;
use App\Services\Training\LastPerformance;
use App\Services\Training\SessionScreen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The exercise screen: what to lift, what was lifted last time, and where
 * sets against this occasion get recorded.
 *
 * Keyed on the occurrence, not the action, matching every other record-side
 * seam in this module (`PerformedSetController`, `OccurrenceLogController`,
 * `SessionController::show`) — a set is a fact about one occasion.
 *
 * The URL names two things and they are two separate questions. Owning the
 * occasion is what `Gate::authorize('log', ...)` settles; it says nothing
 * about the exercise, because the catalogue is shared and the id in the URL
 * is bound straight off the table. So this read is scoped by
 * {@see Exercise::availableTo()} as well — the same rule
 * {@see StoreRoutineExerciseRequest} and
 * {@see StorePerformedSetRequest} already apply on
 * the write side. Without it, an occasion you own is enough to render a
 * stranger's private exercise, name and instructions included. Refused as a
 * 404 rather than a 403 for the same reason the two requests do: an exercise
 * outside your catalogue is one that does not exist as far as you are
 * concerned, and a 403 would confirm the id is real.
 *
 * Record, never prescribe: the routine row supplies the target sets/reps the
 * user wrote onto the routine, `LastPerformance` supplies last session's own
 * numbers as pure information, and `PerformedSet` supplies what is already
 * recorded this occasion. Nothing computed here is a suggested weight, a
 * record detection, a 1RM, or a fraction of one — see `LastPerformance`'s
 * own docblock for why that read stays a read.
 */
class ExerciseController extends Controller
{
    public function show(Occurrence $occurrence, Exercise $exercise, Request $request, LastPerformance $lastPerformance, SessionScreen $screen): Response
    {
        Gate::authorize('log', $occurrence);

        abort_unless(
            Exercise::query()->availableTo($request->user())->whereKey($exercise->id)->exists(),
            404,
        );

        $occurrence->loadMissing(['action', 'log']);

        // The whole routine, not just this row: the screen says which exercise
        // of the workout this is and where the next one is.
        $routine = collect($screen->for($occurrence));
        $row = $routine->first(fn (array $row): bool => $row['exercise']->is($exercise));

        $performedSets = PerformedSet::query()
            ->where('occurrence_id', $occurrence->id)
            ->where('exercise_id', $exercise->id)
            ->orderBy('set_number')
            ->get();

        $timezone = $request->user()->timezone ?? (string) config('app.timezone');
        $last = $lastPerformance->forExercise($exercise, $occurrence);

        return Inertia::render('training/exercise', [
            'occurrence_id' => $occurrence->id,
            'action_title' => $occurrence->action->title,
            'is_logged' => $occurrence->log !== null,
            'routine' => $routine
                ->map(fn (array $row): array => [
                    'id' => $row['exercise']->id,
                    'name' => $row['exercise']->name,
                    'target_sets' => $row['target_sets'],
                    'performed_count' => $row['performed_sets']->count(),
                ])
                ->values()
                ->all(),
            'exercise' => [
                'id' => $exercise->id,
                'name' => $exercise->name,
                'target_sets' => $row['target_sets'] ?? null,
                'target_reps' => $row['target_reps'] ?? null,
                'instructions' => $exercise->instructions ?? [],
                'image_path' => $exercise->image_path,
            ],
            'performed_sets' => $performedSets
                ->map(fn (PerformedSet $set): array => [
                    'id' => $set->id,
                    'reps' => $set->reps,
                    'weight' => $set->weight === null ? null : (float) $set->weight,
                ])
                ->values()
                ->all(),
            'last' => $last === null ? null : [
                'performed_at' => $last['performed_at']->timezone($timezone)->toIso8601String(),
                'sets' => $last['sets'],
            ],
        ]);
    }
}
