@extends('layouts.portal')

@section('title', __('portal.consultations'))
@section('page_title', __('portal.consultations'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('Consultation oversight') }}</h1>
            <p class="rb-page-sub">{{ __('Review flagged conversations and take action.') }}</p>
        </div>
        <div class="rb-lang-toggle">
            <a href="{{ route('admin.consultations.index', ['scope' => 'flagged']) }}" class="{{ $onlyFlagged ? 'is-active' : '' }}">{{ __('Flagged') }}</a>
            <a href="{{ route('admin.consultations.index', ['scope' => 'all']) }}" class="{{ !$onlyFlagged ? 'is-active' : '' }}">{{ __('portal.all') }}</a>
        </div>
    </div>

    <div class="rb-card">
        <div class="rb-card-body is-flush">
            @if($conversations->isEmpty())
                <div class="rb-empty">
                    <div class="rb-empty-icon">💬</div>
                    <div class="rb-empty-title">{{ __('No conversations') }}</div>
                    <div class="rb-empty-text">{{ __('There are no conversations to review.') }}</div>
                </div>
            @else
                <div class="rb-table-wrap">
                    <table class="rb-table">
                        <thead>
                            <tr>
                                <th>{{ __('Subject') }}</th>
                                <th>{{ __('Participants') }}</th>
                                <th>{{ __('portal.messages') }}</th>
                                <th>{{ __('Flag') }}</th>
                                <th>{{ __('Last activity') }}</th>
                                <th class="rb-text-right">{{ __('portal.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($conversations as $conv)
                                <tr>
                                    <td class="rb-wrap">
                                        <a href="{{ route('admin.consultations.show', $conv) }}" class="rb-cell-primary">{{ $conv->subject ?: __('(no subject)') }}</a>
                                        @if($conv->part)<div class="rb-cell-muted">{{ $conv->part->title }}</div>@endif
                                    </td>
                                    <td class="rb-cell-muted">
                                        {{ $conv->customer?->name ?? '—' }}
                                        @if($conv->merchant) ↔ {{ $conv->merchant->name }} @endif
                                        @if($conv->specialist) ↔ {{ $conv->specialist->name }} @endif
                                    </td>
                                    <td>{{ $conv->messages_count }}</td>
                                    <td>
                                        @if($conv->is_flagged)
                                            <span class="rb-badge is-red">{{ __('Flagged') }}</span>
                                        @else
                                            <span class="rb-badge is-green">{{ __('Clear') }}</span>
                                        @endif
                                    </td>
                                    <td class="rb-cell-muted">{{ $conv->last_message_at?->diffForHumans() ?? '—' }}</td>
                                    <td class="rb-text-right">
                                        <a href="{{ route('admin.consultations.show', $conv) }}" class="rb-btn rb-btn-ghost rb-btn-sm">{{ __('portal.view') }}</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @include('layouts.partials.pagination', ['paginator' => $conversations])
            @endif
        </div>
    </div>
@endsection
