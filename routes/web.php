<?php

use App\Http\Controllers\ActionController;
use App\Http\Controllers\ActionLogController;
use App\Http\Controllers\CatchUpController;
use App\Http\Controllers\CompanionBuildController;
use App\Http\Controllers\CompanionController;
use App\Http\Controllers\CompanionItemController;
use App\Http\Controllers\CompanionNameController;
use App\Http\Controllers\CompanionNodeController;
use App\Http\Controllers\CompanionShelterController;
use App\Http\Controllers\CompanionSkillController;
use App\Http\Controllers\CompanionStashController;
use App\Http\Controllers\CompanionWoodpileController;
use App\Http\Controllers\ExperimentController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\IntentionController;
use App\Http\Controllers\LoopRecordController;
use App\Http\Controllers\NotebookController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\OccurrenceLogController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\QuickLogController;
use App\Http\Controllers\Training\ExerciseCatalogueController;
use App\Http\Controllers\Training\ExerciseController;
use App\Http\Controllers\Training\OwnExerciseController;
use App\Http\Controllers\Training\PerformedSetController;
use App\Http\Controllers\Training\ProgressionController;
use App\Http\Controllers\Training\RoutineController;
use App\Http\Controllers\Training\SessionController;
use App\Http\Controllers\VerdictController;
use App\Models\Intention;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'landing')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // The daily-driver screen: what is due in the user's local day, and which
    // experiment is waiting on a verdict. Named `dashboard` because Fortify's
    // post-login redirect (config/fortify.php → home) targets that name — the
    // name must survive any future move.
    Route::get('dashboard', [NotebookController::class, 'index'])->name('dashboard');

    // Loops (the Intention model): list, detail and the write endpoints, all
    // sharing the same Actions as the MCP server.
    Route::resource('loops', IntentionController::class)
        ->parameters(['loops' => 'intention'])
        ->only(['index', 'create', 'show', 'store', 'update', 'destroy']);

    // What happened, as against what the loop is. Nested under the loop rather
    // than under progress because it is about one loop and is reached from the
    // loops list as often as from a progress card — a `/progress/…` URL would
    // be lying about half its visitors.
    Route::get('loops/{intention}/record', LoopRecordController::class)
        ->name('loops.record');

    // Answering the review the dashboard already surfaces. Keyed on the strategy
    // version, because the version is what carries the verdict.
    Route::post('strategies/{strategy}/verdict', [VerdictController::class, 'store'])
        ->name('strategies.verdict.store');

    // Starting the next version. Append-only: StartExperiment supersedes the
    // current version rather than editing it.
    Route::post('loops/{intention}/experiments', [ExperimentController::class, 'store'])
        ->name('loops.experiments.store');

    // A note is an observation that is not an outcome. Append-only: no edit,
    // no delete.
    Route::post('loops/{intention}/notes', [NoteController::class, 'store'])
        ->name('loops.notes.store');

    // The action layer, editable between experiments. `destroy` archives —
    // see ActionController::destroy for why the verb and the write differ.
    Route::post('loops/{intention}/actions', [ActionController::class, 'store'])
        ->name('loops.actions.store');
    Route::delete('actions/{action}', [ActionController::class, 'destroy'])
        ->name('actions.destroy');

    // Log an action's outcome (completion / failure + reason).
    Route::post('actions/{action}/logs', [ActionLogController::class, 'store'])
        ->name('actions.logs.store');

    // Begin a recording session: materialises the occasion a session's sets
    // and eventual verdict hang on, then redirects straight into the session
    // screen below. See MaterialisesOccasion for why this never logs — the
    // verdict is still a separate press, by a person, afterwards.
    Route::post('actions/{action}/session', [SessionController::class, 'materialise'])
        ->name('training.session.materialise');

    // The dedicated session screen: the routine, its target sets/reps, and
    // how many of each are already recorded, plus the plain verdict controls
    // every occasion already has. Keyed on the occurrence, exactly as its own
    // record (PerformedSet) and read model (SessionScreen) are.
    Route::get('occurrences/{occurrence}/session', [SessionController::class, 'show'])
        ->name('training.session.show');

    // Opens that workout where it was left: the next exercise with sets to do,
    // or the session screen when there is none. A read that only redirects, so
    // the cards on Today and Catch-up can link to it.
    Route::get('occurrences/{occurrence}/session/resume', [SessionController::class, 'resume'])
        ->name('training.session.resume');

    // The exercise screen (task 7): what to lift, what was lifted last time,
    // and where sets against this occasion are recorded. Named and routed
    // now, ahead of the screen itself, so the session screen's link into it
    // goes through a generated Wayfinder helper rather than a hardcoded URL.
    Route::get('occurrences/{occurrence}/exercises/{exercise}', [ExerciseController::class, 'show'])
        ->name('training.exercise.show');

    // Record one set against an occasion — the gym workflow's record
    // extension site, written. Keyed on the occurrence, exactly as
    // PerformedSet itself is: sets are ticked off during a session, long
    // before anyone presses Done or Missed.
    Route::post('occurrences/{occurrence}/sets', [PerformedSetController::class, 'store'])
        ->name('occurrences.sets.store');

    // Putting a recorded set right, or taking one out. Scoped, so the set has
    // to belong to the occasion the gate was asked about.
    Route::patch('occurrences/{occurrence}/sets/{performedSet}', [PerformedSetController::class, 'update'])
        ->scopeBindings()
        ->name('occurrences.sets.update');
    Route::delete('occurrences/{occurrence}/sets/{performedSet}', [PerformedSetController::class, 'destroy'])
        ->scopeBindings()
        ->name('occurrences.sets.destroy');

    // Searching the exercise catalogue, for the routine editor's picker. JSON,
    // not a page: it feeds a control on a screen the user is already on. Scoped
    // to the shared catalogue plus the user's own additions.
    // Throttled because this is the module's only unbounded-cardinality read:
    // every other training route resolves one bound model, this one runs a
    // `like` scan over the whole catalogue. 60/minute per user clears typing a
    // term and correcting it several times over, and bounds a script that
    // walks the catalogue a letter at a time.
    Route::get('exercises', [ExerciseCatalogueController::class, 'index'])
        ->middleware('throttle:60,1')
        ->name('training.exercises.index');

    // What was lifted on one exercise, across every session that recorded it.
    // Keyed on the exercise alone — the only training screen that is about a
    // movement rather than about one occasion, and reachable outside a
    // session for that reason. Unthrottled, unlike the catalogue search above:
    // this resolves one bound model rather than scanning the catalogue.
    Route::get('exercises/{exercise}/progression', [ProgressionController::class, 'show'])
        ->name('training.progression.show');

    // Correcting or deleting an exercise the user added themselves, from its
    // own history page. A shared one is refused: see ExercisePolicy.
    Route::patch('exercises/{exercise}', [OwnExerciseController::class, 'update'])
        ->name('training.exercises.update');
    Route::delete('exercises/{exercise}', [OwnExerciseController::class, 'destroy'])
        ->name('training.exercises.destroy');

    // The routine: what an action's occasions are meant to contain, one row
    // per exercise — the gym workflow's config extension site. See
    // ActionExercise and RoutineController.
    Route::post('actions/{action}/exercises', [RoutineController::class, 'store'])
        ->name('actions.exercises.store');
    // The same routine row, for a movement the catalogue does not have: saves
    // the exercise as the user's own and puts it on the routine together.
    Route::post('actions/{action}/exercises/own', [OwnExerciseController::class, 'store'])
        ->name('actions.exercises.own.store');
    Route::patch('actions/{action}/exercises/reorder', [RoutineController::class, 'reorder'])
        ->name('actions.exercises.reorder');
    Route::patch('actions/{action}/exercises/{actionExercise}', [RoutineController::class, 'update'])
        ->name('actions.exercises.update');
    Route::delete('actions/{action}/exercises/{actionExercise}', [RoutineController::class, 'destroy'])
        ->name('actions.exercises.destroy');

    // Edit an action's schedule (time + recurrence, or an anchored cue).
    Route::patch('actions/{action}', [ActionController::class, 'update'])->name('actions.update');

    // Catch up on occasions that passed unlogged. Keyed on the occasion rather
    // than the action, so logging Tuesday on Friday dates the outcome by the
    // occasion it describes and leaves every other occasion untouched.
    Route::get('catch-up', [CatchUpController::class, 'index'])->name('catch-up');
    Route::post('occurrences/{occurrence}/logs', [OccurrenceLogController::class, 'store'])
        ->name('occurrences.logs.store');

    // Blob: what the record has grown, and when each part of it arrived. A read
    // over the existing tables — there is nothing companion-shaped in the
    // database to fetch.
    Route::get('companion', [CompanionController::class, 'index'])->name('companion');

    // What the user calls their companion. Not earned, not bought, not on the
    // ladder: naming a creature is not an achievement. Clearing it puts the
    // name back to "Blob", so renaming is never final.
    Route::patch('companion/name', [CompanionNameController::class, 'update'])->name('companion.name');

    // Touching something in the clearing. One route for both halves of the
    // gesture, because from the user's side it is one gesture — you click the
    // reeds, and what happens depends on whether Blob knows what reeds are.
    Route::post('companion/nodes/{node}', [CompanionNodeController::class, 'store'])
        ->name('companion.nodes.store');

    // Spending the record, and putting what was gathered together. Both are
    // posted from inside the bag and both leave it open.
    Route::post('companion/skills', [CompanionSkillController::class, 'store'])->name('companion.skills.store');
    Route::post('companion/build', [CompanionBuildController::class, 'store'])->name('companion.build.store');

    // Tipping a stack out. The one route in this feature that destroys, and it
    // is reachable only for the categories the bag actually carries — a tool
    // is on the belt and a container is the room itself, so neither is here.
    Route::delete('companion/items/{item}', [CompanionItemController::class, 'destroy'])
        ->name('companion.items.destroy');

    // The chest: one route for both directions, because it is one gesture with
    // a sign on it. Two routes would be two names for moving a stack between
    // two lists, and the copy would drift apart.
    Route::post('companion/stash', [CompanionStashController::class, 'store'])
        ->name('companion.stash.store');

    // ONE DIRECTION, because there is only one: nothing comes back out of the
    // pile. That is what makes it a place material is spent rather than a third
    // place it is kept, and it is the whole of what this phase adds.
    Route::post('companion/woodpile', [CompanionWoodpileController::class, 'store'])
        ->name('companion.woodpile.store');

    // Putting up a stage of the shelter. Posted from inside the bag like the
    // other two, and the only writer of what is built.
    Route::post('companion/shelter', [CompanionShelterController::class, 'store'])
        ->name('companion.shelter.store');

    // The in-app inbox: delivered cues + read state.
    Route::get('inbox', [InboxController::class, 'index'])->name('inbox');
    Route::patch('inbox/read-all', [InboxController::class, 'markAllRead'])->name('inbox.read-all');
    Route::patch('inbox/{notification}/read', [InboxController::class, 'markRead'])->name('inbox.read');

    // The progress dashboard: active-loop metric cards (index) and a per-loop
    // drill-in (detail). Read-only aggregation over the loop's own data.
    Route::get('progress', [ProgressController::class, 'index'])->name('progress');
    // The per-loop drill-in, which for a while folded into the loop page and
    // now has a screen of its own again. The route name survives so nothing
    // that generates the URL breaks and no bookmark 404s — and it points at the
    // record, which is what this URL always meant.
    Route::get('progress/{intention}', function (Intention $intention) {
        // Authorized here rather than left to the redirect target. Without it a
        // stranger's loop answers 302 instead of 403 — the record still
        // refuses them, but the refusal should happen at the door.
        Gate::authorize('view', $intention);

        return redirect()->route('loops.record', $intention);
    })->name('progress.show');

    // The record, in full, in the user's hands. Read-only by design — see
    // ExportController for why there is no importer.
    Route::get('export', [ExportController::class, 'show'])->name('export.show');
});

// Answering a cue straight from the email. Outside `auth` by design — see
// QuickLogController for the trade this accepts and what bounds it. Opening the
// link only asks; the same signed address, posted, is what records.
Route::middleware(['signed', 'throttle:20,1'])->group(function () {
    Route::get('o/{occurrence}/{outcome}', [QuickLogController::class, 'show'])->name('occurrences.quick-log');
    Route::post('o/{occurrence}/{outcome}', [QuickLogController::class, 'store'])->name('occurrences.quick-log.store');
});

require __DIR__.'/settings.php';
