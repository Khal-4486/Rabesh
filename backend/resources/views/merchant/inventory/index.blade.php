@extends('layouts.portal')

@section('title', __('portal.inventory'))
@section('page_title', __('portal.inventory'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ __('portal.inventory') }}</h1>
            <p class="rb-page-sub">{{ __('Manage your parts listings.') }}</p>
        </div>
        <a href="{{ route('merchant.inventory.create') }}" class="rb-btn rb-btn-primary">＋ {{ __('New listing') }}</a>
    </div>

    <form method="GET" class="rb-filters">
        <div class="rb-field">
            <label class="rb-label">{{ __('portal.search') }}</label>
            <input type="text" name="q" value="{{ request('q') }}" class="rb-input" placeholder="{{ __('Title, OEM, brand…') }}">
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
            @if($parts->isEmpty())
                <div class="rb-empty">
                    <div class="rb-empty-icon">▦</div>
                    <div class="rb-empty-title">{{ __('No listings found') }}</div>
                    <div class="rb-empty-text">{{ __('Create your first listing to start selling.') }}</div>
                    <div class="rb-mb-2"></div>
                    <a href="{{ route('merchant.inventory.create') }}" class="rb-btn rb-btn-primary">＋ {{ __('New listing') }}</a>
                </div>
            @else
                <div class="rb-table-wrap">
                    <table class="rb-table">
                        <thead>
                            <tr>
                                <th>{{ __('Photo') }}</th>
                                <th>@include('layouts.partials.sort', ['column' => 'title', 'label' => __('Title'), 'sort' => $sort, 'dir' => $dir])</th>
                                <th>{{ __('Category') }}</th>
                                <th>@include('layouts.partials.sort', ['column' => 'price', 'label' => __('Price'), 'sort' => $sort, 'dir' => $dir])</th>
                                <th>@include('layouts.partials.sort', ['column' => 'stock', 'label' => __('Stock'), 'sort' => $sort, 'dir' => $dir])</th>
                                <th>@include('layouts.partials.sort', ['column' => 'status', 'label' => __('portal.status'), 'sort' => $sort, 'dir' => $dir])</th>
                                <th class="rb-text-right">{{ __('portal.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($parts as $part)
                                @php $img = $part->primaryImage->first() ?? $part->images->first() ?? null; @endphp
                                <tr>
                                    <td>
                                        @if($img)
                                            <img src="{{ asset('storage/'.$img->path) }}" class="rb-thumb" alt="">
                                        @else
                                            <span class="rb-thumb is-empty">▦</span>
                                        @endif
                                    </td>
                                    <td class="rb-wrap">
                                        <a href="{{ route('merchant.inventory.edit', $part) }}" class="rb-cell-primary">{{ $part->title }}</a>
                                        @if($part->brand)<div class="rb-cell-muted">{{ $part->brand }}</div>@endif
                                    </td>
                                    <td class="rb-cell-muted">{{ $part->category?->name ?? '—' }}</td>
                                    <td class="rb-money">{{ number_format((float) $part->price, 2) }} {{ $part->currency }}</td>
                                    <td>{{ $part->stock }}</td>
                                    <td>@include('layouts.partials.badge', ['status' => $part->status])</td>
                                    <td class="rb-text-right">
                                        <div class="rb-btn-group" style="justify-content:flex-end">
                                            <a href="{{ route('merchant.inventory.edit', $part) }}" class="rb-btn rb-btn-ghost rb-btn-sm">{{ __('portal.edit') }}</a>
                                            @if($part->status->value !== 'sold')
                                                <form method="POST" action="{{ route('merchant.inventory.stock', $part) }}" style="display:inline"
                                                      data-confirm="{{ __('Mark this listing as sold?') }}">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="sold">
                                                    <button type="submit" class="rb-btn rb-btn-ghost rb-btn-sm">{{ __('Sold') }}</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('merchant.inventory.destroy', $part) }}" style="display:inline"
                                                  data-confirm="{{ __('Delete this listing permanently?') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="rb-btn rb-btn-danger rb-btn-sm">{{ __('portal.delete') }}</button>
                                            </form>
                                        </div>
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
