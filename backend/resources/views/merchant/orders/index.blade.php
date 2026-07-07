@extends('layouts.portal')

@section('title', __('portal.orders'))
@section('page_title', __('portal.orders'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('Incoming orders') }}</h1>
            <p class="rb-page-sub">{{ __('Accept, prepare and hand off orders for delivery.') }}</p>
        </div>
    </div>

    <form method="GET" class="rb-filters">
        <div class="rb-field">
            <label class="rb-label">{{ __('portal.search') }}</label>
            <input type="text" name="q" value="{{ request('q') }}" class="rb-input" placeholder="{{ __('Order code…') }}">
        </div>
        <div class="rb-field">
            <label class="rb-label">{{ __('portal.status') }}</label>
            <select name="status" class="rb-select">
                <option value="">{{ __('portal.all') }}</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="rb-field">
            <button type="submit" class="rb-btn rb-btn-ghost">{{ __('portal.filter') }}</button>
        </div>
    </form>

    <div class="rb-card">
        <div class="rb-card-body is-flush">
            @if($orders->isEmpty())
                <div class="rb-empty">
                    <div class="rb-empty-icon">🛒</div>
                    <div class="rb-empty-title">{{ __('No orders found') }}</div>
                    <div class="rb-empty-text">{{ __('portal.no_results_hint') }}</div>
                </div>
            @else
                <div class="rb-table-wrap">
                    <table class="rb-table">
                        <thead>
                            <tr>
                                <th>@include('layouts.partials.sort', ['column' => 'code', 'label' => __('Order'), 'sort' => $sort, 'dir' => $dir])</th>
                                <th>{{ __('Customer') }}</th>
                                <th>{{ __('Items') }}</th>
                                <th>@include('layouts.partials.sort', ['column' => 'total', 'label' => __('Total'), 'sort' => $sort, 'dir' => $dir])</th>
                                <th>@include('layouts.partials.sort', ['column' => 'status', 'label' => __('portal.status'), 'sort' => $sort, 'dir' => $dir])</th>
                                <th>@include('layouts.partials.sort', ['column' => 'placed_at', 'label' => __('Placed'), 'sort' => $sort, 'dir' => $dir])</th>
                                <th class="rb-text-right">{{ __('portal.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($orders as $order)
                                <tr>
                                    <td class="rb-cell-primary">
                                        <a href="{{ route('merchant.orders.show', $order) }}">{{ $order->code }}</a>
                                    </td>
                                    <td>{{ $order->customer?->name ?? '—' }}</td>
                                    <td class="rb-cell-muted">{{ $order->items->count() }}</td>
                                    <td class="rb-money">{{ number_format((float) $order->total, 2) }}</td>
                                    <td>@include('layouts.partials.badge', ['status' => $order->status])</td>
                                    <td class="rb-cell-muted">{{ $order->placed_at?->format('Y-m-d') ?? '—' }}</td>
                                    <td class="rb-text-right">
                                        <a href="{{ route('merchant.orders.show', $order) }}" class="rb-btn rb-btn-ghost rb-btn-sm">{{ __('portal.view') }}</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @include('layouts.partials.pagination', ['paginator' => $orders])
            @endif
        </div>
    </div>
@endsection
