<?php

namespace App\Policies;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Only the person who added an exercise may change or delete it.
 *
 * The two refusals differ on purpose. A shared exercise is one the user can
 * see, so they are told no. Somebody else's own is one that does not exist as
 * far as they are concerned, the same answer every other route here gives.
 */
class ExercisePolicy
{
    public function update(User $user, Exercise $exercise): Response
    {
        return $this->own($user, $exercise);
    }

    public function delete(User $user, Exercise $exercise): Response
    {
        return $this->own($user, $exercise);
    }

    private function own(User $user, Exercise $exercise): Response
    {
        return match ($exercise->user_id) {
            $user->id => Response::allow(),
            null => Response::deny(),
            default => Response::denyAsNotFound(),
        };
    }
}
