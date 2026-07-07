@extends('layouts.portal')

@section('title', __('portal.disputes'))
@section('page_title', __('portal.disputes'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('Return requests') }}</h1>
            <p class="rb-page-sub">{{ __('Resolve buyer-protection disputes.') }}</p>
        </div>
    </div>

    <form method="GET" class="rb-filters">
        <div class="rb-field">
            <label class="rb-label">{{ __('portal.status') }}</label>
            <select name="status" class="rb-select" onchange="this.form.submit()">
                @foreach($statuses as $s)
                    <option value="{{ $s->value }}" @selected($currentStatus === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="rb-card">
        <div class="rb-card-body is-flush">
            @if($disputes->isEmpty())
                <div class="rb-empty">
                    <div class="rb-empty-icon">⚖</div>
                    <div class="rb-empty-title">{{ __('No disputes') }}</div>
                    <div class="rb-empty-text">{{ __('There are no return requests in this state.') }}</div>
                </div>
            @else
                <div class="rb-table-wrap">
                    <table class="rb-table">
                        <thead>
                            <tr>
                                <th>{{ __('Order') }}</th>
                                <th>{{ __('Customer') }}</th>
                                <th>{{ __('Merchant') }}</th>
                                <th>{{ __('Reason') }}</th>
                                <th>{{ __('portal.status') }}</th>
                                <th>{{ __('Filed') }}</th>
                                <th class="rb-text-right">{{ __('portal.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($disputes as $dispute)
                                <tr>
                                    <td class="rb-cell-primary">
                                        <a href="{{ route('admin.disputes.show', $dispute) }}">{{ $dispute->order?->code ?? '—' }}</a>
                                    </td>
                                    <td class="rb-cell-muted">{{ $dispute->customer?->name ?? '—' }}</td>
                                    <td class="rb-cell-muted">{{ $dispute->order?->merchant?->name ?? '—' }}</td>
                                    <td class="rb-wrap">{{ $dispute->reason }}</td>
                                    <td>@include('layouts.partials.badge', ['status' => $dispute->status])</td>
                                    <td class="rb-cell-muted">{{ $dispute->created_at?->format('Y-m-d') }}</td>
                                    <td class="rb-text-right">
                                        <a href="{{ route('admin.disputes.show', $dispute) }}" class="rb-btn rb-btn-ghost rb-btn-sm">{{ __('portal.view') }}</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @include('layouts.partials.pagination', ['paginator' => $disputes])
            @endif
        </div>
    </div>
@endsection
