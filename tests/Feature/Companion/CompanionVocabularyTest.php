<?php

namespace Tests\Feature\Companion;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Blob is not a score, and this is the guard that keeps it that way.
 *
 * Scanning the source rather than the rendered output on purpose: the words
 * that would undo this feature are the ones a well-meaning later edit adds to a
 * label, a tooltip or a comment, long before anyone thinks to test for them.
 *
 * The feature's own tests are excluded — they have to name the banned words in
 * order to assert their absence.
 */
class CompanionVocabularyTest extends TestCase
{
    /**
     * Every file the feature owns.
     *
     * @return list<string>
     */
    private function sourceFiles(): array
    {
        $root = dirname(__DIR__, 3);

        return [
            $root.'/config/companion.php',
            $root.'/config/workflows.php',
            $root.'/app/Services/Companion/CompanionResolver.php',
            $root.'/app/Services/Companion/CompanionState.php',
            $root.'/app/Services/Companion/CompanionAnnouncement.php',
            $root.'/app/Services/Companion/CompanionRemarks.php',
            // The economy behind the bag. Scanned by nothing until F2, which
            // is exactly the gap BLOB.md warns about: a companion source file
            // absent from this list is one no rule applies to, and this
            // project has been bitten by that before.
            $root.'/app/Services/Companion/CompanionBag.php',
            $root.'/app/Services/Companion/CompanionWallet.php',
            $root.'/app/Services/Companion/CompanionEconomyException.php',
            $root.'/app/Services/Companion/CompanionCapacityException.php',
            $root.'/app/Models/Companion.php',
            $root.'/app/Models/CompanionItem.php',
            $root.'/app/Models/CompanionStashItem.php',
            $root.'/app/Models/CompanionNode.php',
            $root.'/app/Models/CompanionSkill.php',
            $root.'/app/Actions/LearnSkill.php',
            $root.'/app/Actions/MeetNode.php',
            $root.'/app/Actions/HarvestNode.php',
            $root.'/app/Actions/BuildItem.php',
            $root.'/app/Actions/BuildShelter.php',
            $root.'/app/Actions/SalvageTheCabin.php',
            // The one path in the feature that destroys something. It is the
            // likeliest place in the whole app for a scolding word to appear,
            // which is exactly why it is scanned.
            $root.'/app/Actions/DropItem.php',
            $root.'/app/Actions/StashItem.php',
            $root.'/app/Actions/UnstashItem.php',
            $root.'/app/Actions/StackWood.php',
            $root.'/app/Listeners/StockCompanionNodes.php',
            $root.'/app/Http/Controllers/CompanionNodeController.php',
            $root.'/app/Http/Controllers/CompanionSkillController.php',
            $root.'/app/Http/Controllers/CompanionBuildController.php',
            $root.'/app/Http/Controllers/CompanionItemController.php',
            $root.'/app/Http/Controllers/CompanionStashController.php',
            $root.'/app/Http/Controllers/CompanionWoodpileController.php',
            $root.'/app/Http/Controllers/CompanionShelterController.php',
            $root.'/app/Http/Controllers/CompanionNameController.php',
            $root.'/app/Services/Workflows/WorkflowRegistry.php',
            $root.'/app/Services/Workflows/WorkflowDefinition.php',
            $root.'/app/Services/Workflows/MaterialisesOccasion.php',
            $root.'/app/Models/CompanionRemark.php',
            $root.'/app/Models/Exercise.php',
            $root.'/app/Models/ActionExercise.php',
            $root.'/app/Models/PerformedSet.php',
            // database/data/exercises.json is excluded on purpose: it is a
            // committed, imported export of 876 third-party exercises and
            // will contain arbitrary prose no vocabulary rule can constrain.
            $root.'/database/seeders/ExerciseCatalogueSeeder.php',
            $root.'/app/Actions/WriteBlobRemark.php',
            $root.'/app/Mcp/Tools/WriteBlobRemarkTool.php',
            $root.'/app/Http/Controllers/CompanionController.php',
            $root.'/resources/js/hooks/use-sprite-clock.ts',
            $root.'/resources/js/patyourself/companion-animations.ts',
            $root.'/resources/js/patyourself/sprite-layout.ts',
            $root.'/resources/js/patyourself/sprite-items.tsx',
            $root.'/resources/js/patyourself/sprites/README.md',
            $root.'/resources/js/patyourself/companion.tsx',
            $root.'/resources/js/patyourself/blob-renderer.tsx',
            $root.'/resources/js/patyourself/companion-room.tsx',
            // The one surface in the feature that shows something you do not
            // have yet, which makes it the one most likely to start keeping
            // score. It belongs on this list more than anything else on it.
            $root.'/resources/js/patyourself/companion-bag.tsx',
            $root.'/resources/js/patyourself/part-of-day.ts',
            $root.'/resources/js/patyourself/scenes.ts',
            $root.'/resources/js/patyourself/scenes/README.md',
            $root.'/resources/js/patyourself/ui/README.md',
            $root.'/resources/js/patyourself/workflows.ts',
            $root.'/resources/js/patyourself/workflow-record.tsx',
            $root.'/resources/js/patyourself/workflow-config.tsx',
            // Not a training file: it holds the outcome labels and the reason
            // copy for every screen in the app (dashboard, catch-up, the gym
            // session), which is exactly the user-facing copy this list
            // exists to scan. It replaced three separate copies of that
            // form, each of which this list would otherwise have had to
            // list on its own.
            $root.'/resources/js/patyourself/verdict-form.tsx',
            $root.'/resources/js/pages/companion.tsx',
            $root.'/app/Actions/Training/AddRoutineExercise.php',
            $root.'/app/Actions/Training/AddOwnExercise.php',
            $root.'/app/Actions/Training/DeleteOwnExercise.php',
            $root.'/app/Actions/Training/UpdateOwnExercise.php',
            $root.'/app/Actions/Training/CorrectSet.php',
            $root.'/app/Actions/Training/RecordSet.php',
            $root.'/app/Actions/Training/RemoveSet.php',
            $root.'/app/Actions/Training/RemoveRoutineExercise.php',
            $root.'/app/Actions/Training/ReorderRoutine.php',
            $root.'/app/Actions/Training/UpdateRoutineExercise.php',
            $root.'/app/Http/Controllers/Training/ExerciseCatalogueController.php',
            $root.'/app/Http/Controllers/Training/ExerciseController.php',
            $root.'/app/Http/Controllers/Training/OwnExerciseController.php',
            $root.'/app/Http/Controllers/Training/PerformedSetController.php',
            $root.'/app/Http/Controllers/Training/ProgressionController.php',
            $root.'/app/Http/Controllers/Training/RoutineController.php',
            $root.'/app/Http/Controllers/Training/SessionController.php',
            $root.'/app/Http/Requests/Training/ReorderRoutineRequest.php',
            $root.'/app/Http/Requests/Training/StoreOwnExerciseRequest.php',
            $root.'/app/Http/Requests/Training/UpdateOwnExerciseRequest.php',
            $root.'/app/Http/Requests/Training/StorePerformedSetRequest.php',
            $root.'/app/Http/Requests/Training/StoreRoutineExerciseRequest.php',
            $root.'/app/Http/Requests/Training/UpdatePerformedSetRequest.php',
            $root.'/app/Http/Requests/Training/UpdateRoutineExerciseRequest.php',
            $root.'/app/Services/Training/DuplicateExerciseException.php',
            $root.'/app/Services/Training/ExerciseInUseException.php',
            $root.'/app/Services/Training/ExerciseHistory.php',
            $root.'/app/Services/Training/LastPerformance.php',
            $root.'/app/Services/Training/RoutineOrderException.php',
            $root.'/app/Services/Training/SessionScreen.php',
            $root.'/resources/js/pages/training/exercise.tsx',
            $root.'/resources/js/pages/training/progression.tsx',
            $root.'/resources/js/pages/training/session.tsx',
            $root.'/resources/js/patyourself/training/exercise-animation.tsx',
            $root.'/resources/js/patyourself/training/exercise-picture.tsx',
            $root.'/resources/js/patyourself/training/gym-record.tsx',
            $root.'/resources/js/patyourself/training/own-exercise.tsx',
            $root.'/resources/js/patyourself/training/set-entry.tsx',
            $root.'/resources/js/patyourself/training/set-grid.tsx',
            $root.'/resources/js/patyourself/training/sets.ts',
            // The two setup surfaces. The routine editor especially: it is
            // where a person writes the targets every other gym screen quotes
            // back at them, so it is the most tempting place in the module to
            // start scoring what they wrote against what they did.
            $root.'/resources/js/patyourself/training/routine-editor.tsx',
            $root.'/resources/js/pages/loops/show.tsx',
            $root.'/resources/js/patyourself/loops/action-layer.tsx',
            $root.'/resources/js/patyourself/loops/anatomy.tsx',
            // The labels three select controls render, so it is where a
            // cadence gets its user-facing name.
            $root.'/resources/js/patyourself/loops/recurrences.ts',
            // Not merely a formatter any more: it authors the phrase the loop
            // screen reads a schedule out in — "weekly from 23 Sep at 07:30",
            // "on 23 Sep at 07:30" — rather than concatenating values it was
            // handed, so it is a place copy can now be written.
            $root.'/resources/js/patyourself/loops/cadence.ts',
            $root.'/resources/js/patyourself/loops/experiment-card.tsx',
            $root.'/resources/js/patyourself/loops/loop-settings.tsx',
        ];
    }

    /**
     * `%` is excluded here rather than listed: a percentage is a completion
     * score, and the ladder copy is already checked for one in
     * CompanionLadderTest. Source files legitimately use `%` in other ways.
     *
     * @return list<array{string}>
     */
    public static function bannedVocabularyProvider(): array
    {
        return [
            ['streak'],
            ['congratulation'],
            ['well done'],
            ['completion rate'],
            ['percent'],
            ['points'],
            ['level up'],
            // Blob never needs the user. It has no hunger, no loneliness and
            // nothing that decays while nobody is looking, so none of these
            // words has anywhere legitimate to appear.
            ['lonely'],
            ['hungry'],
            ['misses you'],
            ['neglect'],
            ['cooldown'],
        ];
    }

    #[DataProvider('bannedVocabularyProvider')]
    public function test_the_feature_never_keeps_score(string $banned): void
    {
        foreach ($this->sourceFiles() as $path) {
            $this->assertFileExists($path);
            $this->assertStringNotContainsStringIgnoringCase(
                $banned,
                (string) file_get_contents($path),
                basename($path).' says "'.$banned.'"',
            );
        }
    }
}
