@extends('layouts.portal')

@section('title', __('portal.part_requests'))
@section('page_title', __('portal.part_requests'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('Open part requests') }}</h1>
            <p class="rb-page-sub">{{ __('Customers looking for parts — submit a competitive bid.') }}</p>
        </div>
    </div>

    <form method="GET" class="rb-filters">
        <div class="rb-field">
            <label class="rb-label">{{ __('portal.search') }}</label>
            <input type="text" name="q" value="{{ request('q') }}" class="rb-input" placeholder="{{ __('Part name…') }}">
        </div>
        <div class="rb-field">
            <button type="submit" class="rb-btn rb-btn-ghost">{{ __('portal.filter') }}</button>
        </div>
    </form>

    <div class="rb-card">
        <div class="rb-card-body is-flush">
            @if($requests->isEmpty())
                <div class="rb-empty">
                    <div class="rb-empty-icon">⇄</div>
                    <div class="rb-empty-title">{{ __('No open requests') }}</div>
                    <div class="rb-empty-text">{{ __('New customer requests will appear here.') }}</div>
                </div>
            @else
                <div class="rb-table-wrap">
                    <table class="rb-table">
                        <thead>
                            <tr>
                                <th>{{ __('Part') }}</th>
                                <th>{{ __('Vehicle') }}</th>
                                <th>{{ __('Bids') }}</th>
                                <th>{{ __('Expires') }}</th>
                                <th class="rb-text-right">{{ __('portal.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($requests as $req)
                                <tr>
                                    <td class="rb-wrap">
                                        <a href="{{ route('merchant.requests.show', $req) }}" class="rb-cell-primary">{{ $req->part_name }}</a>
                                        <div class="rb-cell-muted">{{ $req->category?->name ?? __('Any category') }}</div>
                                    </td>
                                    <td class="rb-cell-muted">
                                        {{ $req->vehicle?->label() ?? ($req->vin ? 'VIN '.$req->vin : '—') }}
                                    </td>
                                    <td>
                                        <span class="rb-badge is-slate">{{ $req->bids_count }}</span>
                                        @if(isset($myBids[$req->id]))
                                            <span class="rb-badge is-blue">{{ __('You bid') }}</span>
                                        @endif
                                    </td>
                                    <td class="rb-cell-muted">{{ $req->expires_at?->diffForHumans() ?? '—' }}</td>
                                    <td class="rb-text-right">
                                        <a href="{{ route('merchant.requests.show', $req) }}" class="rb-btn rb-btn-primary rb-btn-sm">
                                            {{ isset($myBids[$req->id]) ? __('portal.view') : __('Bid') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @include('layouts.partials.pagination', ['paginator' => $requests])
            @endif
        </div>
    </div>
@endsection
