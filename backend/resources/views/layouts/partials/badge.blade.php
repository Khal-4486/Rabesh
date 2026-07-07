@php
    /**
     * Status badge. Usage:
     *   @include('layouts.partials.badge', ['status' => $enumOrString, 'label' => optional])
     */
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $label = $label ?? (method_exists($status, 'label') ? $status->label() : ucwords(str_replace('_', ' ', $value)));

    $map = [
        // users
        'active' => 'is-green', 'pending' => 'is-amber', 'rejected' => 'is-red', 'banned' => 'is-red',
        // parts
        'sold' => 'is-slate', 'out_of_stock' => 'is-slate',
        // orders
        'accepted' => 'is-blue', 'ready_for_pickup' => 'is-cyan', 'out_for_delivery' => 'is-cyan',
        'delivered' => 'is-blue', 'completed' => 'is-green', 'cancelled' => 'is-red', 'under_review' => 'is-amber',
        // part_requests
        'open' => 'is-green', 'fulfilled' => 'is-blue', 'expired' => 'is-slate', 'closed' => 'is-slate',
        // bids
        'submitted' => 'is-amber',
        // reviews / returns
        'approved' => 'is-green',
    ];
    $cls = $map[$value] ?? 'is-slate';
@endphp
<span class="rb-badge {{ $cls }}">{{ $label }}</span>
