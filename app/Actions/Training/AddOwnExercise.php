<?php

namespace App\Actions\Training;

use App\Models\Exercise;
use App\Models\User;
use App\Services\Training\DuplicateExerciseException;
use Illuminate\Support\Str;

/**
 * Adds a movement the catalogue does not have, for one person. The only place
 * an exercise with a `user_id` comes from.
 *
 * It says nothing about a routine: the picker puts the new exercise on one in
 * the same breath, and Claude's tool does not.
 *
 * "Already there" is asked within what this person can see. Asking the whole
 * table would refuse a name because a stranger had used it, and tell them so.
 */
final readonly class AddOwnExercise
{
    /**
     * @throws DuplicateExerciseException
     */
    public function handle(User $user, string $name, ?string $equipment): Exercise
    {
        $name = Str::squish($name);

        $existing = Exercise::query()
            ->availableTo($user)
            ->sameAs($name, $equipment)
            ->first();

        if ($existing instanceof Exercise) {
            throw new DuplicateExerciseException($existing);
        }

        return Exercise::create([
            'user_id' => $user->id,
            'name' => $name,
            'equipment' => $equipment,
        ]);
    }
}
