@extends('layouts.portal')

@section('title', __('portal.analytics'))
@section('page_title', __('portal.analytics'))

@php
    $maxOrders = max(1, collect($trend)->max('orders'));
    $maxRevenue = max(1, collect($trend)->max('revenue'));
@endphp

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('Analytics') }}</h1>
            <p class="rb-page-sub">{{ __('Platform performance across users, orders and listings.') }}</p>
        </div>
    </div>

    <div class="rb-stats">
        <div class="rb-stat">
            <div class="rb-stat-icon is-blue">◔</div>
            <div><div class="rb-stat-value">{{ number_format($totals['users']) }}</div><div class="rb-stat-label">{{ __('Users') }}</div></div>
        </div>
        <div class="rb-stat">
            <div class="rb-stat-icon is-amber">🛒</div>
            <div><div class="rb-stat-value">{{ number_format($totals['orders']) }}</div><div class="rb-stat-label">{{ __('Orders') }}</div></div>
        </div>
        <div class="rb-stat">
            <div class="rb-stat-icon is-green">▦</div>
            <div><div class="rb-stat-value">{{ number_format($totals['listings']) }}</div><div class="rb-stat-label">{{ __('Listings') }}</div></div>
        </div>
        <div class="rb-stat">
            <div class="rb-stat-icon is-cyan">💰</div>
            <div><div class="rb-stat-value rb-money">{{ number_format((float) $totals['revenue'], 2) }}</div><div class="rb-stat-label">{{ __('Revenue (LYD)') }}</div></div>
        </div>
    </div>

    {{-- Monthly trend --}}
    <div class="rb-card rb-mb-3">
        <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Last 6 months') }}</h2></div>
        <div class="rb-card-body">
            <div style="display:flex;align-items:flex-end;gap:18px;height:200px;padding-top:12px">
                @foreach($trend as $t)
                    <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;height:100%;justify-content:flex-end">
                        <div class="rb-cell-muted" style="font-size:12px">{{ number_format($t['orders']) }}</div>
                        <div style="width:70%;max-width:48px;border-radius:8px 8px 0 0;background:linear-gradient(180deg,#38bdf8,#2563eb);height:{{ round(($t['orders'] / $maxOrders) * 140) + 4 }}px"
                             title="{{ $t['label'] }}: {{ $t['orders'] }} orders, {{ number_format($t['revenue'], 2) }} LYD"></div>
                        <div class="rb-cell-muted" style="font-size:12px;white-space:nowrap">{{ $t['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="rb-grid-2">
        <div>
            {{-- Orders by status --}}
            <div class="rb-card rb-mb-3">
                <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Orders by status') }}</h2></div>
                <div class="rb-card-body">
                    @php $totOrders = max(1, array_sum($ordersByStatus)); @endphp
                    @foreach($ordersByStatus as $status => $count)
                        <div class="rb-mb-2">
                            <div class="rb-flex-between" style="margin-bottom:4px">
                                <span>@include('layouts.partials.badge', ['status' => \App\Enums\OrderStatus::from($status)])</span>
                                <span class="rb-cell-muted">{{ number_format($count) }}</span>
                            </div>
                            <div style="height:8px;border-radius:999px;background:var(--rb-surface-2);overflow:hidden">
                                <div style="height:100%;background:var(--rb-primary);width:{{ round(($count / $totOrders) * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Listings by status --}}
            <div class="rb-card">
                <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Listings by status') }}</h2></div>
                <div class="rb-card-body">
                    @php $totListings = max(1, array_sum($listingsByStatus)); @endphp
                    @foreach($listingsByStatus as $status => $count)
                        <div class="rb-mb-2">
                            <div class="rb-flex-between" style="margin-bottom:4px">
                                <span>@include('layouts.partials.badge', ['status' => \App\Enums\PartStatus::from($status)])</span>
                                <span class="rb-cell-muted">{{ number_format($count) }}</span>
                            </div>
                            <div style="height:8px;border-radius:999px;background:var(--rb-surface-2);overflow:hidden">
                                <div style="height:100%;background:var(--rb-success);width:{{ round(($count / $totListings) * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div>
            {{-- Users breakdown --}}
            <div class="rb-card rb-mb-3">
                <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Users by role') }}</h2></div>
                <div class="rb-card-body">
                    <dl class="rb-dl">
                        @foreach($usersByRole as $role => $count)
                            <dt>{{ \App\Enums\Role::from($role)->label() }}</dt>
                            <dd class="rb-money">{{ number_format($count) }}</dd>
                        @endforeach
                    </dl>
                    <hr style="border:none;border-top:1px solid var(--rb-border);margin:16px 0">
                    <dl class="rb-dl">
                        @foreach($usersByStatus as $status => $count)
                            <dt>{{ \App\Enums\UserStatus::from($status)->label() }}</dt>
                            <dd>@include('layouts.partials.badge', ['status' => \App\Enums\UserStatus::from($status), 'label' => number_format($count)])</dd>
                        @endforeach
                    </dl>
                </div>
            </div>

            {{-- Top merchants --}}
            <div class="rb-card">
                <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Top merchants') }}</h2></div>
                <div class="rb-card-body is-flush">
                    @if($topMerchants->isEmpty())
                        <div class="rb-empty"><div class="rb-empty-icon">🏪</div><div class="rb-empty-title">{{ __('No completed sales yet') }}</div></div>
                    @else
                        <div class="rb-table-wrap">
                            <table class="rb-table" style="min-width:0">
                                <thead><tr><th>{{ __('Merchant') }}</th><th>{{ __('Orders') }}</th><th class="rb-text-right">{{ __('Revenue') }}</th></tr></thead>
                                <tbody>
                                    @foreach($topMerchants as $row)
                                        <tr>
                                            <td class="rb-cell-primary">{{ $row->merchant?->name ?? '—' }}</td>
                                            <td>{{ number_format($row->orders) }}</td>
                                            <td class="rb-text-right rb-money">{{ number_format((float) $row->revenue, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
