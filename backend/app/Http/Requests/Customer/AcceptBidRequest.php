<?php

namespace App\Http\Requests\Customer;

use App\Enums\Role;
use App\Models\PartRequest;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Accept a merchant bid on one of the customer's own part requests (FR-7.4).
 * That the accepted bid belongs to this request, and that both are still in an
 * acceptable state, is enforced by BidService in the controller; ownership of
 * the request is enforced here.
 */
class AcceptBidRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null || ! $user->hasRole(Role::Customer)) {
            return false;
        }

        /** @var PartRequest|null $partRequest */
        $partRequest = $this->route('part_request');

        return $partRequest instanceof PartRequest && $partRequest->customer_id === $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
