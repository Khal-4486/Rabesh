@extends('layouts.portal')

@section('title', __('portal.moderation'))
@section('page_title', __('portal.moderation'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('Listings pending review') }}</h1>
            <p class="rb-page-sub">{{ __('Approve or reject merchant submissions before they go live.') }}</p>
        </div>
        <a href="{{ route('admin.moderation.reviews') }}" class="rb-btn rb-btn-ghost">★ {{ __('portal.reviews') }}</a>
    </div>

    <div class="rb-card">
        <div class="rb-card-body is-flush">
            @if($parts->isEmpty())
                <div class="rb-empty">
                    <div class="rb-empty-icon">✓</div>
                    <div class="rb-empty-title">{{ __('Nothing to review') }}</div>
                    <div class="rb-empty-text">{{ __('The moderation queue is empty.') }}</div>
                </div>
            @else
                <div class="rb-table-wrap">
                    <table class="rb-table">
                        <thead>
                            <tr>
                                <th>{{ __('Photo') }}</th>
                                <th>{{ __('Title') }}</th>
                                <th>{{ __('Merchant') }}</th>
                                <th>{{ __('Category') }}</th>
                                <th class="rb-text-right">{{ __('Price') }}</th>
                                <th>{{ __('Submitted') }}</th>
                                <th class="rb-text-right">{{ __('portal.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($parts as $part)
                                @php $img = $part->primaryImage->first() ?? null; @endphp
                                <tr>
                                    <td>
                                        @if($img)<img src="{{ asset('storage/'.$img->path) }}" class="rb-thumb" alt="">
                                        @else<span class="rb-thumb is-empty">▦</span>@endif
                                    </td>
                                    <td class="rb-wrap">
                                        <a href="{{ route('admin.moderation.listings.show', $part) }}" class="rb-cell-primary">{{ $part->title }}</a>
                                    </td>
                                    <td class="rb-cell-muted">{{ $part->merchant?->name ?? '—' }}</td>
                                    <td class="rb-cell-muted">{{ $part->category?->name ?? '—' }}</td>
                                    <td class="rb-text-right rb-money">{{ number_format((float) $part->price, 2) }}</td>
                                    <td class="rb-cell-muted">{{ $part->created_at?->format('Y-m-d') }}</td>
                                    <td class="rb-text-right">
                                        <a href="{{ route('admin.moderation.listings.show', $part) }}" class="rb-btn rb-btn-ghost rb-btn-sm">{{ __('Review') }}</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @include('layouts.partials.pagination', ['paginator' => $parts])
            @endif
        </div>
    </div>
@endsection
