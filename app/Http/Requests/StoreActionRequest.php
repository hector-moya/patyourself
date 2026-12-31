<?php

namespace App\Http\Requests;

use App\Concerns\FormMessages;
use App\Services\Scheduling\Recurrence;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActionRequest extends FormRequest
{
    use FormMessages;

    public function authorize(): bool
    {
        return true; // ownership is enforced in the controller via the IntentionPolicy
    }

    /**
     * Mirrors RescheduleActionRequest's shape so the add and edit forms speak
     * the same language, plus the title an existing action already has.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'kind' => ['required', 'in:clock,anchored'],
            'time' => ['nullable', 'required_if:kind,clock', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'recurrence' => ['nullable', Rule::in(Recurrence::tokens())],
            'anchor' => ['nullable', 'required_if:kind,anchored', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->actionMessages();
    }
}
