@extends('layouts.portal')

@section('title', $order->code)
@section('page_title', __('portal.orders'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ $order->code }}</h1>
            <p class="rb-page-sub">
                @include('layouts.partials.badge', ['status' => $order->status])
                <span class="rb-text-muted">· {{ $order->placed_at?->format('Y-m-d H:i') }}</span>
            </p>
        </div>
        <a href="{{ route('merchant.orders.index') }}" class="rb-btn rb-btn-ghost">← {{ __('portal.back') }}</a>
    </div>

    {{-- Action bar based on current status --}}
    @php $allowed = $order->status->allowedNext(); @endphp
    @if(in_array(\App\Enums\OrderStatus::Accepted, $allowed, true)
        || in_array(\App\Enums\OrderStatus::Rejected, $allowed, true)
        || in_array(\App\Enums\OrderStatus::ReadyForPickup, $allowed, true))
        <div class="rb-card rb-mb-3">
            <div class="rb-card-body">
                <div class="rb-flex-between" style="flex-wrap:wrap;gap:12px">
                    <div class="rb-text-muted">{{ __('Move this order to its next stage:') }}</div>
                    <div class="rb-btn-group">
                        @if(in_array(\App\Enums\OrderStatus::Accepted, $allowed, true))
                            <form method="POST" action="{{ route('merchant.orders.accept', $order) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="rb-btn rb-btn-success">✓ {{ __('Accept order') }}</button>
                            </form>
                        @endif
                        @if(in_array(\App\Enums\OrderStatus::ReadyForPickup, $allowed, true))
                            <form method="POST" action="{{ route('merchant.orders.ready', $order) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="rb-btn rb-btn-primary">📦 {{ __('Mark ready for pickup') }}</button>
                            </form>
                        @endif
                        @if(in_array(\App\Enums\OrderStatus::Rejected, $allowed, true))
                            <form method="POST" action="{{ route('merchant.orders.reject', $order) }}"
                                  data-confirm="{{ __('Reject this order?') }}" class="rb-flex rb-gap-sm">
                                @csrf @method('PATCH')
                                <input type="text" name="note" class="rb-input rb-btn-sm" style="width:auto" placeholder="{{ __('Reason (optional)') }}" maxlength="255">
                                <button type="submit" class="rb-btn rb-btn-danger">✕ {{ __('Reject') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="rb-grid-2">
        <div>
            <div class="rb-card rb-mb-3">
                <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Items') }}</h2></div>
                <div class="rb-card-body is-flush">
                    <div class="rb-table-wrap">
                        <table class="rb-table">
                            <thead>
                                <tr>
                                    <th>{{ __('Item') }}</th>
                                    <th>{{ __('Unit price') }}</th>
                                    <th>{{ __('Qty') }}</th>
                                    <th class="rb-text-right">{{ __('Line total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($order->items as $item)
                                    <tr>
                                        <td class="rb-wrap rb-cell-primary">{{ $item->title_snapshot }}</td>
                                        <td class="rb-money">{{ number_format((float) $item->price_snapshot, 2) }}</td>
                                        <td>{{ $item->quantity }}</td>
                                        <td class="rb-text-right rb-money">{{ number_format($item->lineTotal(), 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="rb-text-right rb-text-muted">{{ __('Subtotal') }}</td>
                                    <td class="rb-text-right rb-money">{{ number_format((float) $order->subtotal, 2) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="rb-text-right rb-text-muted">{{ __('Delivery fee') }}</td>
                                    <td class="rb-text-right rb-money">{{ number_format((float) $order->delivery_fee, 2) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="rb-text-right"><strong>{{ __('Total') }}</strong></td>
                                    <td class="rb-text-right rb-money"><strong>{{ number_format((float) $order->total, 2) }} LYD</strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="rb-card">
                <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Status history') }}</h2></div>
                <div class="rb-card-body">
                    @if($order->statusHistory->isEmpty())
                        <p class="rb-text-muted rb-mb-0">{{ __('No history recorded yet.') }}</p>
                    @else
                        <div class="rb-timeline">
                            @foreach($order->statusHistory as $entry)
                                <div class="rb-timeline-item">
                                    <span class="rb-timeline-dot"></span>
                                    <div class="rb-timeline-status">{{ $entry->status->label() }}</div>
                                    <div class="rb-timeline-meta">
                                        {{ $entry->created_at?->format('Y-m-d H:i') }}
                                        @if($entry->changedBy) · {{ $entry->changedBy->name }} @endif
                                    </div>
                                    @if($entry->note)<div class="rb-timeline-note">{{ $entry->note }}</div>@endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="rb-card">
            <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Delivery & customer') }}</h2></div>
            <div class="rb-card-body">
                <dl class="rb-dl">
                    <dt>{{ __('Customer') }}</dt>
                    <dd>{{ $order->customer?->name ?? '—' }}<br><span class="rb-cell-muted">{{ $order->customer?->phone }}</span></dd>
                    <dt>{{ __('Payment') }}</dt>
                    <dd>{{ strtoupper($order->payment_method) }} @if($order->cod_collected)<span class="rb-badge is-green">{{ __('Collected') }}</span>@endif</dd>
                    <dt>{{ __('Address') }}</dt>
                    <dd>{{ $order->delivery_address }}<br>{{ $order->delivery_city }}</dd>
                    <dt>{{ __('Driver') }}</dt>
                    <dd>{{ $order->driver?->name ?? __('Not yet assigned') }}</dd>
                    @if($order->buyer_protection_until)
                        <dt>{{ __('Buyer protection') }}</dt>
                        <dd>{{ __('until') }} {{ $order->buyer_protection_until->format('Y-m-d H:i') }}</dd>
                    @endif
                </dl>

                @if($order->returnRequest)
                    <div class="rb-alert rb-alert-warning" style="margin-top:16px">
                        ⚠ {{ __('A return request is :status.', ['status' => $order->returnRequest->status->label()]) }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
