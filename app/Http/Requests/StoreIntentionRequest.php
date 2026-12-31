<?php

namespace App\Http\Requests;

use App\Concerns\FormMessages;
use App\Models\Intention;
use App\Models\Strategy;
use App\Services\Scheduling\Recurrence;
use App\Services\Workflows\WorkflowRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a manually-authored loop.
 */
class StoreIntentionRequest extends FormRequest
{
    use FormMessages;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', 'string', Rule::in(Intention::TYPES)],
            'status' => ['sometimes', 'string', Rule::in(self::STATUSES)],
            'cue' => ['required', 'string', 'max:2000'],
            'craving' => ['required', 'string', 'max:2000'],
            'response' => ['required', 'string', 'max:2000'],
            'reward' => ['required', 'string', 'max:2000'],
            // Chosen from the registry, never typed. A tag was the earlier
            // answer and it fails silently on `Gym`, `gimnasio` or a trailing
            // space, with nothing on screen to say why.
            'workflow' => ['sometimes', 'nullable', 'string', Rule::in(app(WorkflowRegistry::class)->names())],

            // The first experiment. Optional at this boundary so the API keeps
            // accepting a bare chain, but a loop without one can never carry an
            // action, so the in-app form always sends it.
            'strategy' => ['sometimes', 'array'],
            'strategy.intervention_point' => ['required_with:strategy', 'string', Rule::in(Strategy::INTERVENTION_POINTS)],
            'strategy.approach' => ['required_with:strategy', 'string', 'max:2000'],
            'strategy.rationale' => ['nullable', 'string', 'max:2000'],

            // The first action hangs off the first experiment, so it is refused
            // rather than silently dropped when no experiment comes with it.
            'action' => ['sometimes', 'array', Rule::prohibitedIf(fn (): bool => ! $this->has('strategy'))],
            'action.title' => ['required_with:action', 'string', 'max:255'],
            'action.kind' => ['required_with:action', 'string', Rule::in(['clock', 'anchored'])],
            'action.time' => ['nullable', 'required_if:action.kind,clock', 'date_format:H:i'],
            'action.recurrence' => ['nullable', 'string', Rule::in(Recurrence::tokens())],
            'action.anchor' => ['nullable', 'required_if:action.kind,anchored', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->loopMessages(),
            ...$this->actionMessages('action.'),
            'strategy.approach.required_with' => __('Say what you will try.'),
        ];
    }

    /** The statuses a user may set on their own loop. */
    public const STATUSES = [
        Intention::STATUS_ACTIVE,
        Intention::STATUS_PAUSED,
        Intention::STATUS_ARCHIVED,
        Intention::STATUS_COMPLETED,
    ];
}
