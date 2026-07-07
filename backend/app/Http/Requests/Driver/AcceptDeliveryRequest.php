<?php

namespace App\Http\Requests\Driver;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Ownership/RBAC guard for a driver claiming a delivery (UC-15, FR-15.2). The
 * order must currently be ready for pickup and unassigned; an active driver is
 * guaranteed by route middleware. The claim itself is applied in the controller.
 */
class AcceptDeliveryRequest extends FormRequest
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
            && $order->driver_id === null
            && $order->status === OrderStatus::ReadyForPickup;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
