@extends('layouts.portal')

@section('title', __('portal.dashboard'))
@section('page_title', __('portal.dashboard'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('Welcome back, :name', ['name' => auth()->user()->name]) }}</h1>
            <p class="rb-page-sub">{{ __('Your inventory and sales at a glance.') }}</p>
        </div>
        <a href="{{ route('merchant.inventory.create') }}" class="rb-btn rb-btn-primary">＋ {{ __('New listing') }}</a>
    </div>

    <div class="rb-stats">
        <div class="rb-stat">
            <div class="rb-stat-icon is-green">▦</div>
            <div>
                <div class="rb-stat-value">{{ number_format($stats['active_listings']) }}</div>
                <div class="rb-stat-label">{{ __('Active listings') }}</div>
            </div>
        </div>
        <div class="rb-stat">
            <div class="rb-stat-icon is-amber">⏳</div>
            <div>
                <div class="rb-stat-value">{{ number_format($stats['pending_listings']) }}</div>
                <div class="rb-stat-label">{{ __('Awaiting review') }}</div>
            </div>
        </div>
        <div class="rb-stat">
            <div class="rb-stat-icon is-blue">🛒</div>
            <div>
                <div class="rb-stat-value">{{ number_format($stats['new_orders']) }}</div>
                <div class="rb-stat-label">{{ __('New orders') }}</div>
            </div>
        </div>
        <div class="rb-stat">
            <div class="rb-stat-icon is-cyan">🚚</div>
            <div>
                <div class="rb-stat-value">{{ number_format($stats['active_orders']) }}</div>
                <div class="rb-stat-label">{{ __('In progress') }}</div>
            </div>
        </div>
        <div class="rb-stat">
            <div class="rb-stat-icon is-slate">✓</div>
            <div>
                <div class="rb-stat-value">{{ number_format($stats['completed_orders']) }}</div>
                <div class="rb-stat-label">{{ __('Completed') }}</div>
            </div>
        </div>
        <div class="rb-stat">
            <div class="rb-stat-icon is-green">💰</div>
            <div>
                <div class="rb-stat-value rb-money">{{ number_format((float) $revenue, 2) }}</div>
                <div class="rb-stat-label">{{ __('Revenue (LYD)') }}</div>
            </div>
        </div>
    </div>

    <div class="rb-grid-2">
        <div class="rb-card">
            <div class="rb-card-head">
                <h2 class="rb-card-title">{{ __('Recent orders') }}</h2>
                <a href="{{ route('merchant.orders.index') }}" class="rb-btn rb-btn-ghost rb-btn-sm">{{ __('View all') }}</a>
            </div>
            <div class="rb-card-body is-flush">
                @if($recentOrders->isEmpty())
                    <div class="rb-empty">
                        <div class="rb-empty-icon">🛒</div>
                        <div class="rb-empty-title">{{ __('No orders yet') }}</div>
                        <div class="rb-empty-text">{{ __('Incoming orders will appear here.') }}</div>
                    </div>
                @else
                    <div class="rb-table-wrap">
                        <table class="rb-table">
                            <thead>
                                <tr>
                                    <th>{{ __('Order') }}</th>
                                    <th>{{ __('Customer') }}</th>
                                    <th>{{ __('portal.status') }}</th>
                                    <th class="rb-text-right">{{ __('Total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentOrders as $order)
                                    <tr>
                                        <td class="rb-cell-primary">
                                            <a href="{{ route('merchant.orders.show', $order) }}">{{ $order->code }}</a>
                                        </td>
                                        <td>{{ $order->customer?->name ?? '—' }}</td>
                                        <td>@include('layouts.partials.badge', ['status' => $order->status])</td>
                                        <td class="rb-text-right rb-money">{{ number_format((float) $order->total, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="rb-card">
            <div class="rb-card-head">
                <h2 class="rb-card-title">{{ __('Low stock') }}</h2>
            </div>
            <div class="rb-card-body is-flush">
                @if($lowStock->isEmpty())
                    <div class="rb-empty">
                        <div class="rb-empty-icon">✓</div>
                        <div class="rb-empty-title">{{ __('Stock looks healthy') }}</div>
                    </div>
                @else
                    <div class="rb-table-wrap">
                        <table class="rb-table" style="min-width:0">
                            <tbody>
                                @foreach($lowStock as $part)
                                    <tr>
                                        <td class="rb-wrap">
                                            <a href="{{ route('merchant.inventory.edit', $part) }}" class="rb-cell-primary">{{ $part->title }}</a>
                                        </td>
                                        <td class="rb-text-right">
                                            <span class="rb-badge {{ $part->stock == 0 ? 'is-red' : 'is-amber' }}">
                                                {{ trans_choice('{0} Out of stock|{1} :count left|[2,*] :count left', $part->stock, ['count' => $part->stock]) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                <div class="rb-card-body">
                    <a href="{{ route('merchant.requests.index') }}" class="rb-btn rb-btn-ghost rb-btn-block">
                        ⇄ {{ __(':count open part requests', ['count' => $openRequests]) }}
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
