@extends('layouts.portal')

@section('title', __('portal.dashboard'))
@section('page_title', __('portal.dashboard'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('Platform overview') }}</h1>
            <p class="rb-page-sub">{{ __('Marketplace health and pending actions.') }}</p>
        </div>
        <a href="{{ route('admin.analytics.index') }}" class="rb-btn rb-btn-ghost">▧ {{ __('Full analytics') }}</a>
    </div>

    <div class="rb-stats">
        <div class="rb-stat">
            <div class="rb-stat-icon is-blue">◔</div>
            <div><div class="rb-stat-value">{{ number_format($stats['total_users']) }}</div><div class="rb-stat-label">{{ __('Total users') }}</div></div>
        </div>
        <div class="rb-stat">
            <div class="rb-stat-icon is-cyan">🏪</div>
            <div><div class="rb-stat-value">{{ number_format($stats['merchants']) }}</div><div class="rb-stat-label">{{ __('Merchants') }}</div></div>
        </div>
        <div class="rb-stat">
            <div class="rb-stat-icon is-slate">👤</div>
            <div><div class="rb-stat-value">{{ number_format($stats['customers']) }}</div><div class="rb-stat-label">{{ __('Customers') }}</div></div>
        </div>
        <div class="rb-stat">
            <div class="rb-stat-icon is-green">▦</div>
            <div><div class="rb-stat-value">{{ number_format($stats['active_listings']) }}</div><div class="rb-stat-label">{{ __('Active listings') }}</div></div>
        </div>
        <div class="rb-stat">
            <div class="rb-stat-icon is-amber">🛒</div>
            <div><div class="rb-stat-value">{{ number_format($stats['total_orders']) }}</div><div class="rb-stat-label">{{ __('Total orders') }}</div></div>
        </div>
        <div class="rb-stat">
            <div class="rb-stat-icon is-green">💰</div>
            <div><div class="rb-stat-value rb-money">{{ number_format((float) $revenue, 2) }}</div><div class="rb-stat-label">{{ __('Revenue (LYD)') }}</div></div>
        </div>
    </div>

    <div class="rb-card rb-mb-3">
        <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Needs attention') }}</h2></div>
        <div class="rb-card-body">
            <div class="rb-stats" style="margin-bottom:0">
                <a href="{{ route('admin.users.index', ['status' => 'pending']) }}" class="rb-stat" style="text-decoration:none;color:inherit">
                    <div class="rb-stat-icon is-amber">⏳</div>
                    <div><div class="rb-stat-value">{{ $queues['pending_users'] }}</div><div class="rb-stat-label">{{ __('Pending accounts') }}</div></div>
                </a>
                <a href="{{ route('admin.moderation.listings') }}" class="rb-stat" style="text-decoration:none;color:inherit">
                    <div class="rb-stat-icon is-blue">▦</div>
                    <div><div class="rb-stat-value">{{ $queues['pending_listings'] }}</div><div class="rb-stat-label">{{ __('Listings to review') }}</div></div>
                </a>
                <a href="{{ route('admin.disputes.index') }}" class="rb-stat" style="text-decoration:none;color:inherit">
                    <div class="rb-stat-icon is-red">⚖</div>
                    <div><div class="rb-stat-value">{{ $queues['open_disputes'] }}</div><div class="rb-stat-label">{{ __('Open disputes') }}</div></div>
                </a>
                <a href="{{ route('admin.moderation.reviews') }}" class="rb-stat" style="text-decoration:none;color:inherit">
                    <div class="rb-stat-icon is-slate">★</div>
                    <div><div class="rb-stat-value">{{ $queues['pending_reviews'] }}</div><div class="rb-stat-label">{{ __('Reviews to moderate') }}</div></div>
                </a>
                <a href="{{ route('admin.consultations.index') }}" class="rb-stat" style="text-decoration:none;color:inherit">
                    <div class="rb-stat-icon is-red">💬</div>
                    <div><div class="rb-stat-value">{{ $queues['flagged_chats'] }}</div><div class="rb-stat-label">{{ __('Flagged chats') }}</div></div>
                </a>
            </div>
        </div>
    </div>

    <div class="rb-grid-2">
        <div class="rb-card">
            <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Recent orders') }}</h2></div>
            <div class="rb-card-body is-flush">
                @if($recentOrders->isEmpty())
                    <div class="rb-empty"><div class="rb-empty-icon">🛒</div><div class="rb-empty-title">{{ __('No orders yet') }}</div></div>
                @else
                    <div class="rb-table-wrap">
                        <table class="rb-table">
                            <thead><tr><th>{{ __('Order') }}</th><th>{{ __('Merchant') }}</th><th>{{ __('portal.status') }}</th><th class="rb-text-right">{{ __('Total') }}</th></tr></thead>
                            <tbody>
                                @foreach($recentOrders as $order)
                                    <tr>
                                        <td class="rb-cell-primary">{{ $order->code }}</td>
                                        <td class="rb-cell-muted">{{ $order->merchant?->name ?? '—' }}</td>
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
            <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Newest users') }}</h2></div>
            <div class="rb-card-body is-flush">
                @if($recentUsers->isEmpty())
                    <div class="rb-empty"><div class="rb-empty-icon">◔</div><div class="rb-empty-title">{{ __('No users') }}</div></div>
                @else
                    <div class="rb-table-wrap">
                        <table class="rb-table">
                            <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Role') }}</th><th>{{ __('portal.status') }}</th></tr></thead>
                            <tbody>
                                @foreach($recentUsers as $user)
                                    <tr>
                                        <td class="rb-cell-primary">
                                            <a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a>
                                        </td>
                                        <td class="rb-cell-muted">{{ $user->role->label() }}</td>
                                        <td>@include('layouts.partials.badge', ['status' => $user->status])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
