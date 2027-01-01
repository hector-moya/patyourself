<?php

namespace App\Actions\Training;

use App\Models\Exercise;
use App\Models\User;
use App\Services\Training\DuplicateExerciseException;
use Illuminate\Support\Str;

/**
 * Corrects the name or equipment of an exercise someone added themselves.
 *
 * Nothing recorded is touched. A routine row and a performed set point at the
 * exercise rather than copy its name, so a corrected spelling reaches every
 * past session by itself.
 */
final readonly class UpdateOwnExercise
{
    /**
     * @throws DuplicateExerciseException
     */
    public function handle(User $user, Exercise $exercise, string $name, ?string $equipment): void
    {
        $name = Str::squish($name);

        // Itself excluded: correcting only the capitals matches the row being
        // corrected, and that is not a duplicate.
        $existing = Exercise::query()
            ->availableTo($user)
            ->sameAs($name, $equipment)
            ->whereKeyNot($exercise->id)
            ->first();

        if ($existing instanceof Exercise) {
            throw new DuplicateExerciseException($existing);
        }

        $exercise->update(['name' => $name, 'equipment' => $equipment]);
    }
}
