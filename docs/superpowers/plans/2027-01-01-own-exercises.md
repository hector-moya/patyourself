# Own Exercises Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let a person add, correct and remove their own gym exercises, from the routine picker, the history page and Claude.

**Architecture:** Three single-purpose Actions own the writes; a web controller and one MCP tool call them. Ownership is an `ExercisePolicy`, visibility stays `Exercise::availableTo()`. A duplicate is a typed exception carrying the existing row, which the web turns into a field error plus Inertia flash, and the tool into a normal answer.

**Tech Stack:** Laravel 13, Inertia v3 + React 19, laravel/mcp, PHPUnit 12, vitest.

**Spec:** `docs/superpowers/specs/2027-01-01-own-exercises-design.md`

## Global Constraints

- No migration and no new dependency.
- Name: required, at most 120 characters, whitespace squished. Equipment: null or one of `Exercise::EQUIPMENT`.
- Duplicate means: same name ignoring case, same equipment (null equals null), within `availableTo($user)`.
- Another person's exercise is a 404; a shared one is a 403.
- Gym copy rules (`docs/GYM.md` §8): every new training file joins `CompanionVocabularyTest::sourceFiles()`. The history page may not say record, best, progress or target.
- Raw SQL binds its values: tests run on SQLite, production is MySQL.
- After a route change: `php artisan wayfinder:generate --with-form`.
- The owner's 14 uncommitted files are not touched, reformatted or committed.

## Review Focus

1. Correcting only the capitals of your own exercise ("nordic curl" → "Nordic curl") must save, not be called a duplicate of itself. Task 2.
2. A name already used with other equipment ("Bench Press", machine) is a different exercise and must save. Task 1.
3. Two people adding the same name must not see or block each other. Task 1.
4. An exercise used only by an archived action must not be deletable, and must not give a 500. Task 2.
5. A name that is only spaces, or arrives as a list, gives a message and not a 500. Task 1.

---

### Task 1: Add your own from the picker, server side

**Files:**
- Modify: `app/Models/Exercise.php`, `app/Concerns/FormMessages.php`, `app/Http/Controllers/Training/ExerciseCatalogueController.php`, `routes/web.php`, `tests/Feature/Companion/CompanionVocabularyTest.php`
- Create: `app/Concerns/OwnExerciseRules.php`, `app/Services/Training/DuplicateExerciseException.php`, `app/Actions/Training/AddOwnExercise.php`, `app/Http/Requests/Training/StoreOwnExerciseRequest.php`, `app/Http/Controllers/Training/OwnExerciseController.php`
- Test: `tests/Feature/Training/OwnExerciseTest.php`, `tests/Feature/Training/ExerciseCatalogueSearchTest.php`

**Interfaces:**
- Consumes: `AddRoutineExercise::handle(Action $action, int $exerciseId, int $targetSets, int $targetReps): ActionExercise`
- Produces:
  - `Exercise::EQUIPMENT` (`list<string>`): barbell, dumbbell, body only, cable, machine, kettlebells, bands, medicine ball, exercise ball, foam roll, e-z curl bar, other
  - scope `Exercise::query()->sameAs(string $name, ?string $equipment)`
  - `OwnExerciseRules::ownExerciseRules(): array` (keys `name`, `equipment`); `FormMessages::ownExerciseMessages(): array`
  - `AddOwnExercise::handle(User $user, string $name, ?string $equipment): Exercise`, throws `DuplicateExerciseException` with `public readonly Exercise $existing`
  - `POST actions/{action}/exercises/own`, name `actions.exercises.own.store`, fields `name`, `equipment`, `target_sets`, `target_reps`; on a duplicate: error on `name` and flash `existing_exercise` `{id, name, category, equipment, is_own}`
  - search JSON gains `is_own` per match and a top-level `equipment` list

- [ ] **Step 1: Failing tests** in `OwnExerciseTest`, one per behaviour: saves exercise and routine row together; only its owner finds it by search; duplicate of a shared one (`"  nordic   CURL "`) saves nothing and flashes the existing one; duplicate of your own; same name with other equipment saves; two people can add the same name; spaces-only, list and 121-character names and unknown equipment are refused with a message; missing sets saves no exercise; somebody else's action is a 403 and saves nothing. In the search test: `is_own` and `equipment`. Plus: every `equipment` value in `database/data/exercises.json` is in `Exercise::EQUIPMENT`.
- [ ] **Step 2:** `php artisan test --compact tests/Feature/Training/OwnExerciseTest.php` fails on the missing route.
- [ ] **Step 3:** Implement the interfaces above. `sameAs` uses `whereRaw('lower(name) = ?', [Str::lower(Str::squish($name))])`. The controller wraps both writes in one `DB::transaction`.
- [ ] **Step 4:** Same command passes, with `ExerciseCatalogueSearchTest` and `CompanionVocabularyTest`.
- [ ] **Step 5:** Commit `feat(gym): save an exercise of your own onto a routine`.

### Task 2: Correct or delete your own, server side

**Files:**
- Create: `app/Policies/ExercisePolicy.php`, `app/Services/Training/ExerciseInUseException.php`, `app/Actions/Training/UpdateOwnExercise.php`, `app/Actions/Training/DeleteOwnExercise.php`, `app/Http/Requests/Training/UpdateOwnExerciseRequest.php`
- Modify: `app/Models/Exercise.php`, `OwnExerciseController.php`, `ProgressionController.php`, `routes/web.php`, the vocabulary list
- Test: `OwnExerciseTest.php`, `ProgressionScreenTest.php`

**Interfaces:**
- Produces:
  - `Exercise::inUse(): bool` (any `ActionExercise` or `PerformedSet` row)
  - `UpdateOwnExercise::handle(Exercise $exercise, string $name, ?string $equipment): void`, throws `DuplicateExerciseException`
  - `DeleteOwnExercise::handle(Exercise $exercise): void`, throws `ExerciseInUseException`
  - `PATCH exercises/{exercise}` `training.exercises.update`; `DELETE exercises/{exercise}` `training.exercises.destroy`, which goes to `loops.index` with a toast
  - history page props: `exercise: {id, name, equipment, is_own, can_delete}` and `equipment_options` (empty unless own)

- [ ] **Step 1: Failing tests:** rename reaches the history page of a past session; capitals-only change saves; renaming onto an existing one is refused; a shared one is 403 and somebody else's 404, for both verbs; unused deletes and redirects; in a routine, in an archived action's routine, and with a recorded set are each refused with the exercise kept; history page props for own, shared and used.
- [ ] **Step 2:** They fail on missing routes and props.
- [ ] **Step 3:** Implement. The duplicate check in `UpdateOwnExercise` excludes the exercise itself.
- [ ] **Step 4:** Both files and the vocabulary test pass.
- [ ] **Step 5:** Commit `feat(gym): correct or delete an exercise of your own`.

### Task 3: The picker

**Files:**
- Create: `resources/js/patyourself/training/own-exercise.tsx` (`OwnExerciseFields`)
- Modify: `resources/js/patyourself/training/routine-editor.tsx`
- Test: `routine-editor.test.tsx`

**Interfaces:**
- Consumes: Task 1's route and JSON.
- Produces: `OwnExerciseFields({ idPrefix, name, equipment, options, errors }: { idPrefix: string; name: string; equipment: string | null; options: string[]; errors: Partial<Record<'name' | 'equipment', string>> })`

- [ ] **Step 1: Failing tests:** no offer before a search; offered when nothing matches and when something does; the form opens with the searched words, first letter capital; it posts name, equipment, sets and reps to the own route; a flashed `existing_exercise` shows **Use …**, and pressing it opens the normal form with that id and the same sets and reps; own results say "yours" and only those give an **Edit** link once picked.
- [ ] **Step 2:** `npx vitest run resources/js/patyourself/training/routine-editor.test.tsx` fails on them.
- [ ] **Step 3:** Implement. Sets and reps become state shared by both forms. The "nothing matches" line hides after a successful add.
- [ ] **Step 4:** Passes; `npx tsc --noEmit` clean.
- [ ] **Step 5:** Commit `feat(gym): offer your own exercise when the catalogue has no match`.

### Task 4: The history page

**Files:**
- Modify: `own-exercise.tsx` (add `OwnExerciseSettings`), `resources/js/pages/training/progression.tsx`
- Test: `progression.test.tsx`

**Interfaces:**
- Consumes: Task 2's routes and props, `OwnExerciseFields`.

- [ ] **Step 1: Failing tests:** a shared exercise shows no edit section; your own does, filled in; **Save** patches; **Delete** shows only when `can_delete`, otherwise the line "It stays while a routine uses it or a session has sets on it."; the page with the section open still passes the banned-word check.
- [ ] **Steps 2–4:** Fail, implement, pass.
- [ ] **Step 5:** Commit `feat(gym): edit your own exercise on its history page`.

### Task 5: Claude's tool

**Files:**
- Create: `app/Mcp/Tools/AddOwnExerciseTool.php`
- Modify: `app/Mcp/Servers/PatYourSelfServer.php` (registered after `SearchExercisesTool`, one sentence in the brief)
- Test: `tests/Feature/Mcp/GymToolsTest.php`, `McpEndpointTest.php`

**Interfaces:**
- Produces: tool `add-own-exercise` (`name`, optional `equipment`) → `{exercise_id, name, equipment, already_existed}`

- [ ] **Step 1: Failing tests:** creates it for the caller and it can go straight onto a routine; a duplicate returns the existing id with `already_existed: true` and adds nothing; unknown equipment is an error; the advertised list has 21 names.
- [ ] **Steps 2–4:** Fail, implement, pass.
- [ ] **Step 5:** Commit `feat(mcp): let Claude add an exercise the catalogue lacks`.

### Task 6: Docs and checks

- [ ] Update `docs/GYM.md` (§4–6, §9), `docs/MCP.md` and `README.md` (21 tools), `docs/USER-WORKFLOWS.md` (G13 fixed, K2 and K4 steps, new **G34**: the export leaves out routines and recorded sets). Commit.
- [ ] Full PHPUnit, vitest, tsc, eslint on changed files, with the owner's edits present and from a clean checkout of the commits.
- [ ] Walk it in Chrome on the local site with the test account, at phone width too.
- [ ] Whole-branch review by a fresh reviewer; fix what holds up.
