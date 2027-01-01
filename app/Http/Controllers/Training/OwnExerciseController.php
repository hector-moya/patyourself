<?php

namespace App\Http\Controllers\Training;

use App\Actions\Training\AddOwnExercise;
use App\Actions\Training\AddRoutineExercise;
use App\Http\Controllers\Controller;
use App\Http\Requests\Training\StoreOwnExerciseRequest;
use App\Models\Action;
use App\Services\Training\DuplicateExerciseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Exercises a person adds because the catalogue has no such movement.
 *
 * Adding happens from the routine picker, so it is keyed on the action and
 * gated like every other routine write.
 */
class OwnExerciseController extends Controller
{
    /**
     * Saves the exercise and its routine row, or neither: a name left behind
     * by a failed second write would be refused as a duplicate on the retry.
     */
    public function store(
        StoreOwnExerciseRequest $request,
        Action $action,
        AddOwnExercise $addExercise,
        AddRoutineExercise $addToRoutine,
    ): RedirectResponse {
        Gate::authorize('update', $action);

        try {
            DB::transaction(fn () => $addToRoutine->handle(
                $action,
                $addExercise->handle(
                    $request->user(),
                    $request->validated('name'),
                    $request->validated('equipment'),
                )->id,
                $request->integer('target_sets'),
                $request->integer('target_reps'),
            ));
        } catch (DuplicateExerciseException $e) {
            // The field says what is wrong; this is what the picker needs to
            // offer the existing one in a single press.
            Inertia::flash('existing_exercise', $e->existing->toPickerMatch($request->user()));

            return back()->withErrors(['name' => __($e->getMessage())]);
        }

        return back();
    }
}
