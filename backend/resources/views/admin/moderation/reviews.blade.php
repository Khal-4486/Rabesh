@extends('layouts.portal')

@section('title', __('portal.reviews'))
@section('page_title', __('portal.reviews'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('Reviews pending moderation') }}</h1>
            <p class="rb-page-sub">{{ __('Approve reviews to publish them, or reject inappropriate content.') }}</p>
        </div>
        <a href="{{ route('admin.moderation.listings') }}" class="rb-btn rb-btn-ghost">▦ {{ __('Listings') }}</a>
    </div>

    <div class="rb-card">
        <div class="rb-card-body is-flush">
            @if($reviews->isEmpty())
                <div class="rb-empty">
                    <div class="rb-empty-icon">★</div>
                    <div class="rb-empty-title">{{ __('No reviews to moderate') }}</div>
                    <div class="rb-empty-text">{{ __('The review queue is empty.') }}</div>
                </div>
            @else
                <div class="rb-table-wrap">
                    <table class="rb-table">
                        <thead>
                            <tr>
                                <th>{{ __('Rating') }}</th>
                                <th>{{ __('Comment') }}</th>
                                <th>{{ __('Customer') }}</th>
                                <th>{{ __('Merchant') }}</th>
                                <th>{{ __('Order') }}</th>
                                <th class="rb-text-right">{{ __('portal.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reviews as $review)
                                <tr>
                                    <td>
                                        <span class="rb-stars">
                                            @for($i = 1; $i <= 5; $i++)<span class="{{ $i <= $review->rating ? '' : 'is-off' }}">★</span>@endfor
                                        </span>
                                    </td>
                                    <td class="rb-wrap">{{ $review->comment ?: '—' }}</td>
                                    <td class="rb-cell-muted">{{ $review->customer?->name ?? '—' }}</td>
                                    <td class="rb-cell-muted">{{ $review->merchant?->name ?? '—' }}</td>
                                    <td class="rb-cell-muted">{{ $review->order?->code ?? '—' }}</td>
                                    <td class="rb-text-right">
                                        <div class="rb-btn-group" style="justify-content:flex-end">
                                            <form method="POST" action="{{ route('admin.moderation.reviews.approve', $review) }}" style="display:inline">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="rb-btn rb-btn-success rb-btn-sm">{{ __('portal.approve') }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.moderation.reviews.reject', $review) }}" style="display:inline"
                                                  data-confirm="{{ __('Reject this review?') }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="rb-btn rb-btn-danger rb-btn-sm">{{ __('portal.reject') }}</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @include('layouts.partials.pagination', ['paginator' => $reviews])
            @endif
        </div>
    </div>
@endsection
