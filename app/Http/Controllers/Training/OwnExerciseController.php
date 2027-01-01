<?php

namespace App\Http\Controllers\Training;

use App\Actions\Training\AddOwnExercise;
use App\Actions\Training\AddRoutineExercise;
use App\Actions\Training\DeleteOwnExercise;
use App\Actions\Training\UpdateOwnExercise;
use App\Http\Controllers\Controller;
use App\Http\Requests\Training\StoreOwnExerciseRequest;
use App\Http\Requests\Training\UpdateOwnExerciseRequest;
use App\Models\Action;
use App\Models\Exercise;
use App\Policies\ExercisePolicy;
use App\Services\Training\DuplicateExerciseException;
use App\Services\Training\ExerciseInUseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Exercises a person adds because the catalogue has no such movement.
 *
 * Adding happens from the routine picker, so it is keyed on the action and
 * gated like every other routine write. Correcting and deleting are about the
 * exercise alone, and {@see ExercisePolicy} decides those.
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
            // offer the existing one in a single press. The action goes with
            // it because a loop's screen has one picker per action.
            Inertia::flash('existing_exercise', [
                'action_id' => $action->id,
                ...$e->existing->toPickerMatch($request->user()),
            ]);

            return back()->withErrors(['name' => __($e->getMessage())]);
        }

        return back();
    }

    public function update(
        UpdateOwnExerciseRequest $request,
        Exercise $exercise,
        UpdateOwnExercise $update,
    ): RedirectResponse {
        try {
            $update->handle(
                $request->user(),
                $exercise,
                $request->validated('name'),
                $request->validated('equipment'),
            );
        } catch (DuplicateExerciseException $e) {
            return back()->withErrors(['name' => __($e->getMessage())]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Exercise updated.')]);

        return back();
    }

    /**
     * Goes to the loops afterwards: the page this is pressed on is the page of
     * the exercise that is now gone.
     */
    public function destroy(Exercise $exercise, DeleteOwnExercise $delete): RedirectResponse
    {
        Gate::authorize('delete', $exercise);

        try {
            $delete->handle($exercise);
        } catch (ExerciseInUseException $e) {
            // Only reachable from a page opened before the exercise was used,
            // so the refusal has no field to sit on.
            Inertia::flash('toast', ['type' => 'error', 'message' => __($e->getMessage())]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Exercise deleted.')]);

        return to_route('loops.index');
    }
}
