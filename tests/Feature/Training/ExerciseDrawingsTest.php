<?php

namespace Tests\Feature\Training;

use App\Models\Exercise;
use App\Models\User;
use Database\Seeders\ExerciseCatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The still pictures, for exercises no animation shows: the start and the end
 * of the movement, side by side in one file.
 */
class ExerciseDrawingsTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'migrations/2027_01_01_202301_give_exercises_their_drawings.php';

    public function test_the_list_and_the_files_agree(): void
    {
        $drawings = $this->drawings();
        $catalogue = collect(File::json(database_path('data/exercises.json')))->pluck('id');

        $this->assertNotEmpty($drawings);
        $this->assertSame([], array_values(array_diff(array_keys($drawings), $catalogue->all())));
        $this->assertEqualsCanonicalizing(
            array_values(array_unique($drawings)),
            collect(File::files(public_path('exercise-drawings')))
                ->map(fn ($file): string => $file->getFilenameWithoutExtension())
                ->all(),
        );
    }

    /** One exercise has one picture, and a moving one says more. */
    public function test_no_exercise_has_both_a_drawing_and_an_animation(): void
    {
        $animations = File::json(database_path('data/exercise-animations.json'), JSON_THROW_ON_ERROR);

        $this->assertSame([], array_intersect_key($this->drawings(), $animations));
    }

    public function test_every_drawing_is_small(): void
    {
        foreach (File::files(public_path('exercise-drawings')) as $file) {
            $this->assertSame('png', $file->getExtension());
            $this->assertLessThan(150_000, $file->getSize(), $file->getFilename());
        }
    }

    public function test_the_import_gives_an_exercise_its_drawing(): void
    {
        $this->seed(ExerciseCatalogueSeeder::class);

        $this->assertSame(
            '/exercise-drawings/incline-bench-press-barbell.png',
            Exercise::query()->where('external_id', 'Barbell_Incline_Bench_Press_-_Medium_Grip')->sole()->image_path,
        );
        $this->assertSame(
            '/exercise-drawings/one-arm-upright-row-dumbbell.png',
            Exercise::query()->where('external_id', 'Dumbbell_One-Arm_Upright_Row')->sole()->image_path,
        );
    }

    /** A deploy runs migrations and not the seeder, as for the animations. */
    public function test_the_migration_fills_in_a_catalogue_already_imported(): void
    {
        $drawn = Exercise::factory()->create([
            'external_id' => 'Dumbbell_One-Arm_Upright_Row',
            'user_id' => null,
            'image_path' => null,
        ]);
        $animated = Exercise::factory()->create([
            'external_id' => 'Romanian_Deadlift',
            'user_id' => null,
            'image_path' => '/exercise-animations/deadlift-romanian.mp4',
        ]);
        $own = Exercise::factory()->for(User::factory())->create(['image_path' => null]);

        $migration = require database_path(self::MIGRATION);
        $migration->up();

        $this->assertSame('/exercise-drawings/one-arm-upright-row-dumbbell.png', $drawn->fresh()->image_path);
        $this->assertSame('/exercise-animations/deadlift-romanian.mp4', $animated->fresh()->image_path);
        $this->assertNull($own->fresh()->image_path);

        $migration->down();

        $this->assertNull($drawn->fresh()->image_path);
        $this->assertSame('/exercise-animations/deadlift-romanian.mp4', $animated->fresh()->image_path);
    }

    /**
     * @return array<string, string>
     */
    private function drawings(): array
    {
        return File::json(database_path('data/exercise-drawings.json'), JSON_THROW_ON_ERROR);
    }
}
