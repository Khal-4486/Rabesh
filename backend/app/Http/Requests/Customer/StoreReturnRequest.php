<?php

namespace App\Http\Requests\Customer;

use App\Enums\Role;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Open a return / buyer-protection dispute against a delivered order
 * (UC-10, FR-10.*). Delivered-status and protection-window checks are business
 * rules enforced in the controller (raising DomainException); ownership and
 * shape are enforced here.
 */
class StoreReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null || ! $user->hasRole(Role::Customer)) {
            return false;
        }

        /** @var Order|null $order */
        $order = $this->route('order');

        return $order instanceof Order && $order->customer_id === $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'images' => ['sometimes', 'array', 'max:6'],
            'images.*' => ['image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => __('messages.returns.reason_required'),
            'images.max' => __('messages.returns.images_max'),
            'images.*.image' => __('messages.returns.image_invalid'),
            'images.*.max' => __('messages.returns.image_too_large'),
        ];
    }
}
