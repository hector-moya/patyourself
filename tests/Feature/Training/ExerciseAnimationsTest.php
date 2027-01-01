<?php

namespace Tests\Feature\Training;

use App\Models\Exercise;
use App\Models\User;
use Database\Seeders\ExerciseCatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The pictures on the exercise screen: a committed list of which catalogue
 * entry each animation shows, and the files it names.
 */
class ExerciseAnimationsTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'migrations/2027_01_01_000001_give_exercises_their_animations.php';

    /**
     * A name that points at nothing is a blank box on the screen, and a file
     * nothing points at is weight on every deploy.
     */
    public function test_the_list_and_the_files_agree(): void
    {
        $animations = $this->animations();
        $catalogue = collect(File::json(database_path('data/exercises.json')))->pluck('id');

        $this->assertNotEmpty($animations);
        $this->assertSame([], array_values(array_diff(array_keys($animations), $catalogue->all())));
        $this->assertEqualsCanonicalizing(
            array_values(array_unique($animations)),
            collect(File::files(public_path('exercise-animations')))
                ->map(fn ($file): string => $file->getFilenameWithoutExtension())
                ->all(),
        );
    }

    /**
     * The files sit in the web root, and a folder there wins over a route of
     * the same name: `public/exercises` would take the catalogue search down.
     */
    public function test_the_files_do_not_shadow_a_route(): void
    {
        $this->assertDirectoryDoesNotExist(public_path('exercises'));
    }

    /** Watched on a phone, on whatever signal a gym has. */
    public function test_every_animation_is_small(): void
    {
        foreach (File::files(public_path('exercise-animations')) as $file) {
            $this->assertSame('mp4', $file->getExtension());
            $this->assertLessThan(150_000, $file->getSize(), $file->getFilename());
        }
    }

    public function test_the_import_gives_an_exercise_its_animation(): void
    {
        $this->seed(ExerciseCatalogueSeeder::class);

        $this->assertSame(
            '/exercise-animations/bench-press-barbell.mp4',
            Exercise::query()->where('external_id', 'Barbell_Bench_Press_-_Medium_Grip')->sole()->image_path,
        );
        $this->assertSame(
            count($this->animations()),
            Exercise::query()->where('image_path', 'like', '/exercise-animations/%')->count(),
        );
    }

    /**
     * The seeder is not part of a deploy and migrations are, so this is what
     * puts the pictures on a catalogue that was imported before there were any.
     */
    public function test_the_migration_fills_in_a_catalogue_already_imported(): void
    {
        $shared = Exercise::factory()->create([
            'external_id' => 'Romanian_Deadlift',
            'user_id' => null,
            'image_path' => null,
        ]);
        $without = Exercise::factory()->create([
            'external_id' => 'Barbell_Shoulder_Press',
            'user_id' => null,
            'image_path' => null,
        ]);
        $own = Exercise::factory()->for(User::factory())->create(['image_path' => null]);

        $migration = require database_path(self::MIGRATION);
        $migration->up();

        $this->assertSame('/exercise-animations/deadlift-romanian.mp4', $shared->fresh()->image_path);
        $this->assertNull($without->fresh()->image_path);
        $this->assertNull($own->fresh()->image_path);

        $migration->down();

        $this->assertNull($shared->fresh()->image_path);
    }

    /**
     * @return array<string, string>
     */
    private function animations(): array
    {
        return File::json(database_path('data/exercise-animations.json'), JSON_THROW_ON_ERROR);
    }
}
