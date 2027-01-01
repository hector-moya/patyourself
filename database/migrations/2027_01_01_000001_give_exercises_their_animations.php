<?php

use App\Models\Exercise;
use Database\Seeders\ExerciseCatalogueSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Points the catalogue's exercises at the animations that show them.
 *
 * {@see ExerciseCatalogueSeeder} does the same on import, but a deploy runs
 * migrations and never the seeder, so a catalogue already imported would go on
 * without its pictures until somebody remembered to run it by hand.
 *
 * Safe on a fresh database: the catalogue is empty at migration time, and the
 * import fills the paths in itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (ExerciseCatalogueSeeder::animationPaths() as $externalId => $path) {
            Exercise::query()
                ->whereNull('user_id')
                ->where('external_id', $externalId)
                ->update(['image_path' => $path]);
        }
    }

    public function down(): void
    {
        Exercise::query()->whereNull('user_id')->update(['image_path' => null]);
    }
};
