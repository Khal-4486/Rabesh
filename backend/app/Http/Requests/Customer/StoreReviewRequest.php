<?php

namespace App\Http\Requests\Customer;

use App\Enums\Role;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Leave a merchant review for a completed order (UC-11, FR-11.*). The
 * completed-status and one-review-per-order rules are enforced in the
 * controller; ownership and field shape are enforced here.
 */
class StoreReviewRequest extends FormRequest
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
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => __('messages.reviews.rating_required'),
            'rating.between' => __('messages.reviews.rating_range'),
        ];
    }
}
