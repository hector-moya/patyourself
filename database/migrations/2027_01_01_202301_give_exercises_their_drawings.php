<?php

use App\Models\Exercise;
use Database\Seeders\ExerciseCatalogueSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Points the exercises no animation shows at the drawings that do.
 *
 * The same reason as for the animations: {@see ExerciseCatalogueSeeder} does it
 * on import, and a deploy never runs the seeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (ExerciseCatalogueSeeder::drawingPaths() as $externalId => $path) {
            Exercise::query()
                ->whereNull('user_id')
                ->where('external_id', $externalId)
                ->update(['image_path' => $path]);
        }
    }

    public function down(): void
    {
        Exercise::query()
            ->whereNull('user_id')
            ->whereIn('external_id', array_keys(ExerciseCatalogueSeeder::drawingPaths()))
            ->update(['image_path' => null]);
    }
};
