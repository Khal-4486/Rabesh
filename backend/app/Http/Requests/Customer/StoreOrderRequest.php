<?php

namespace App\Http\Requests\Customer;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Checkout the cart into orders (UC-06, FR-6.2..6.5). COD only — no payment
 * fields. Delivery destination is captured here and passed to OrderService.
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole(Role::Customer);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'delivery_address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:120'],
            'lat' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'lng' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_address.required' => __('messages.orders.address_required'),
            'city.required' => __('messages.orders.city_required'),
            'lat.between' => __('messages.orders.lat_invalid'),
            'lng.between' => __('messages.orders.lng_invalid'),
        ];
    }

    /**
     * Delivery payload shaped for OrderService::createFromCart().
     *
     * @return array{delivery_address: string, delivery_city: string, delivery_latitude: float|null, delivery_longitude: float|null}
     */
    public function deliveryData(): array
    {
        return [
            'delivery_address' => (string) $this->validated('delivery_address'),
            'delivery_city' => (string) $this->validated('city'),
            'delivery_latitude' => $this->filled('lat') ? (float) $this->validated('lat') : null,
            'delivery_longitude' => $this->filled('lng') ? (float) $this->validated('lng') : null,
        ];
    }
}
