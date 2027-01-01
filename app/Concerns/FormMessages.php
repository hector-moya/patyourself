<?php

namespace App\Concerns;

/**
 * What the forms say about a box left empty, in the words on the screen.
 *
 * Laravel's own wording names the field as the code does: "The anchor field is
 * required when kind is anchored." The same boxes appear on several forms under
 * different names, so each message is written once here.
 */
trait FormMessages
{
    /**
     * The title, time and anchor of an action. The prefix is whatever the form
     * puts in front of them: `action_` for an experiment, `action.` for a loop.
     *
     * @return array<string, string>
     */
    protected function actionMessages(string $prefix = ''): array
    {
        return [
            "{$prefix}title.required" => __('Say what to do.'),
            "{$prefix}title.required_if" => __('Say what to do.'),
            "{$prefix}title.required_with" => __('Say what to do.'),
            "{$prefix}time.required_if" => __('Pick a time.'),
            "{$prefix}anchor.required_if" => __('Say what it comes after.'),
        ];
    }

    /**
     * A loop's name and the four links of its chain.
     *
     * @return array<string, string>
     */
    protected function loopMessages(): array
    {
        return [
            'title.required' => __('Give the loop a name.'),
            'cue.required' => __('Say what sets it off.'),
            'craving.required' => __('Say what you are after.'),
            'response.required' => __('Say what you do.'),
            'reward.required' => __('Say what you get from it.'),
        ];
    }

    /**
     * An exercise of a person's own.
     *
     * @return array<string, string>
     */
    protected function ownExerciseMessages(): array
    {
        return [
            'name.required' => __('Give the exercise a name.'),
            'equipment.in' => __('Pick the equipment from the list.'),
        ];
    }

    /**
     * How much of an exercise a routine asks for.
     *
     * @return array<string, string>
     */
    protected function targetMessages(): array
    {
        return [
            'target_sets.required' => __('Enter the sets.'),
            'target_reps.required' => __('Enter the reps.'),
        ];
    }
}
