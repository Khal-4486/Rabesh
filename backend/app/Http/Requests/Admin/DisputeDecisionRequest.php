<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Resolution-note payload for a buyer-protection dispute decision
 * (UC-17 / FR-17.2). Approving a return may omit the note; rejecting one
 * requires it, enforced conditionally below.
 */
class DisputeDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && $actor->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // A rejection must always carry a justification; an approval may omit it.
        $noteRule = $this->routeIs('*.reject') ? 'required' : 'nullable';

        return [
            'note' => [$noteRule, 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => 'A resolution note is required to reject a dispute.',
            'note.max' => 'The note may not be longer than 500 characters.',
        ];
    }
}
