@extends('layouts.portal')

@section('title', $partRequest->part_name)
@section('page_title', __('portal.part_requests'))

@section('content')
    <div class="rb-page-head">
        <div>
            <h1 class="rb-page-title">{{ $partRequest->part_name }}</h1>
            <p class="rb-page-sub">@include('layouts.partials.badge', ['status' => $partRequest->status])</p>
        </div>
        <a href="{{ route('merchant.requests.index') }}" class="rb-btn rb-btn-ghost">← {{ __('portal.back') }}</a>
    </div>

    <div class="rb-grid-2">
        <div class="rb-card">
            <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Request details') }}</h2></div>
            <div class="rb-card-body">
                <dl class="rb-dl">
                    <dt>{{ __('Customer') }}</dt>
                    <dd>{{ $partRequest->customer?->name ?? '—' }}</dd>
                    <dt>{{ __('Category') }}</dt>
                    <dd>{{ $partRequest->category?->name ?? __('Any category') }}</dd>
                    <dt>{{ __('Vehicle') }}</dt>
                    <dd>{{ $partRequest->vehicle?->label() ?? '—' }}</dd>
                    @if($partRequest->vin)
                        <dt>{{ __('VIN') }}</dt>
                        <dd>{{ $partRequest->vin }}</dd>
                    @endif
                    <dt>{{ __('Expires') }}</dt>
                    <dd>{{ $partRequest->expires_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    <dt>{{ __('Description') }}</dt>
                    <dd>{{ $partRequest->description ?: '—' }}</dd>
                </dl>

                @if($partRequest->photo_path)
                    <div class="rb-mb-2"></div>
                    <img src="{{ asset('storage/'.$partRequest->photo_path) }}" alt="" style="max-width:280px;border-radius:10px;border:1px solid var(--rb-border)">
                @endif
            </div>
        </div>

        <div class="rb-card">
            <div class="rb-card-head"><h2 class="rb-card-title">{{ __('Your bid') }}</h2></div>
            <div class="rb-card-body">
                @if($myBid)
                    <div class="rb-alert rb-alert-info rb-mb-2">ℹ {{ __('You have already submitted a bid.') }}</div>
                    <dl class="rb-dl">
                        <dt>{{ __('Price') }}</dt>
                        <dd class="rb-money">{{ number_format((float) $myBid->price, 2) }} LYD</dd>
                        <dt>{{ __('Condition') }}</dt>
                        <dd>{{ $myBid->condition->label() }}</dd>
                        <dt>{{ __('Availability') }}</dt>
                        <dd>{{ $myBid->availability }}</dd>
                        <dt>{{ __('portal.status') }}</dt>
                        <dd>@include('layouts.partials.badge', ['status' => $myBid->status])</dd>
                    </dl>
                @elseif(!$partRequest->status->acceptsBids() || $partRequest->isExpired())
                    <div class="rb-empty">
                        <div class="rb-empty-icon">⏳</div>
                        <div class="rb-empty-title">{{ __('Bidding closed') }}</div>
                        <div class="rb-empty-text">{{ __('This request is no longer accepting bids.') }}</div>
                    </div>
                @else
                    <form method="POST" action="{{ route('merchant.requests.bid', $partRequest) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="rb-field rb-mb-2">
                            <label class="rb-label" for="price">{{ __('Your price (LYD)') }} <span class="rb-req">*</span></label>
                            <input type="number" step="0.01" min="0" id="price" name="price"
                                   class="rb-input @error('price') is-invalid @enderror" value="{{ old('price') }}" required>
                            @error('price') <span class="rb-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="rb-field rb-mb-2">
                            <label class="rb-label" for="condition">{{ __('Condition') }} <span class="rb-req">*</span></label>
                            <select id="condition" name="condition" class="rb-select @error('condition') is-invalid @enderror" required>
                                @foreach($conditions as $c)
                                    <option value="{{ $c->value }}" @selected(old('condition') === $c->value)>{{ $c->label() }}</option>
                                @endforeach
                            </select>
                            @error('condition') <span class="rb-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="rb-field rb-mb-2">
                            <label class="rb-label" for="availability">{{ __('Availability') }} <span class="rb-req">*</span></label>
                            <input type="text" id="availability" name="availability"
                                   class="rb-input @error('availability') is-invalid @enderror"
                                   value="{{ old('availability') }}" maxlength="120"
                                   placeholder="{{ __('e.g. In stock, ready to ship') }}" required>
                            @error('availability') <span class="rb-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="rb-field rb-mb-2">
                            <label class="rb-label" for="photo">{{ __('Photo (optional)') }}</label>
                            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp"
                                   class="rb-input @error('photo') is-invalid @enderror">
                            @error('photo') <span class="rb-error">{{ $message }}</span> @enderror
                        </div>
                        <button type="submit" class="rb-btn rb-btn-primary rb-btn-block">{{ __('Submit bid') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
