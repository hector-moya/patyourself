<?php

namespace App\Mcp\Tools;

use App\Actions\Training\AddOwnExercise;
use App\Concerns\OwnExerciseRules;
use App\Models\Exercise;
use App\Services\Training\DuplicateExerciseException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('add-own-exercise')]
#[Description(<<<'TEXT'
Add a movement the catalogue does not have, as the user's own. Only they will
see it.

Search with search-exercises first, under more than one name: most movements
are already there under another spelling. If it is missing, ask the user before
adding it, and use the name they call it by.

This adds the exercise only. Put it on a routine with add-routine-exercise and
the exercise_id this returns. When the same name and equipment are already
there, nothing is added and already_existed is true: use the id it returns.
TEXT)]
class AddOwnExerciseTool extends Tool
{
    use OwnExerciseRules;

    public function handle(Request $request, AddOwnExercise $add): Response
    {
        $validated = $request->validate($this->ownExerciseRules());

        try {
            $exercise = $add->handle(
                $request->user(),
                $validated['name'],
                // A blank passes the rules and would be stored as one.
                blank($validated['equipment'] ?? null) ? null : $validated['equipment'],
            );

            return $this->answer($exercise, alreadyExisted: false);
        } catch (DuplicateExerciseException $e) {
            // An answer rather than an error: what the coach needs next is an
            // id for the routine, and this is that id.
            return $this->answer($e->existing, alreadyExisted: true);
        }
    }

    private function answer(Exercise $exercise, bool $alreadyExisted): Response
    {
        return Response::json([
            'exercise_id' => $exercise->id,
            'name' => $exercise->name,
            'equipment' => $exercise->equipment,
            'already_existed' => $alreadyExisted,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()
                ->description('What the user calls it, e.g. "Nordic curl". At most 120 characters.')
                ->required(),
            'equipment' => $schema->string()
                ->enum(Exercise::EQUIPMENT)
                ->description('What it is done with. Omit it when none of these fits or the user has not said.'),
        ];
    }
}
