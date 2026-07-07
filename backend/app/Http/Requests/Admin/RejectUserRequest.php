<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Optional-reason payload for administrator account reject/ban actions
 * (UC-16 / FR-16.2). RBAC is enforced by the route's `role:admin` middleware;
 * this request additionally guards that administrator accounts are never
 * rejected or banned.
 */
class RejectUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        if ($actor === null || ! $actor->isAdmin()) {
            return false;
        }

        /** @var \App\Models\User|null $target */
        $target = $this->route('user');

        // Administrator accounts cannot be rejected or banned.
        return $target === null || $target->role !== Role::Admin;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.max' => 'The note may not be longer than 500 characters.',
        ];
    }
}
