<?php

namespace App\Http\Requests\Driver;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for a driver pushing a live GPS ping (FR-9.3/15.3). authorize()
 * enforces that the current driver owns the order and it is still an in-flight
 * delivery (not yet delivered/completed), so location writes stop once the run
 * ends.
 */
class PushLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Order|null $order */
        $order = $this->route('order');

        return $user !== null
            && $user->isDriver()
            && $user->isActive()
            && $order instanceof Order
            && $order->driver_id === $user->id
            && in_array($order->status, [
                OrderStatus::ReadyForPickup,
                OrderStatus::OutForDelivery,
            ], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lat.required' => 'The latitude is required.',
            'lat.between' => 'The latitude must be between -90 and 90.',
            'lng.required' => 'The longitude is required.',
            'lng.between' => 'The longitude must be between -180 and 180.',
        ];
    }
}
